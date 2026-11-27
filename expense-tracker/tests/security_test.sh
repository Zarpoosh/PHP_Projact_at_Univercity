#!/usr/bin/env bash
# آزمون خودکار امنیت و عملکرد.  اجرا:  bash tests/security_test.sh   (نیاز: php, curl)
cd "$(dirname "$0")/.."
ROOT=$(pwd); TMP=$(mktemp -d); PASS=0; FAIL=0; PIDS=""
export DB_SQLITE_PATH="$TMP/test.sqlite"
ok(){ echo "PASS  $1"; PASS=$((PASS+1)); }
bad(){ echo "FAIL  $1"; FAIL=$((FAIL+1)); }
check(){ if eval "$2"; then ok "$1"; else bad "$1"; fi; }
php database/migrate.php >/dev/null || { echo "migrate failed"; exit 1; }
SESS_BACKUP=$(ls storage/sessions 2>/dev/null | wc -l)
start(){ APP_IDLE_TIMEOUT=$2 APP_MAX_LIFETIME=$3 php -S 127.0.0.1:$1 -t public >"$TMP/srv$1.log" 2>&1 & PIDS="$PIDS $!"; }
cleanup(){ kill $PIDS 2>/dev/null; find storage/sessions -name 'sess_*' -newer "$TMP/stamp" -delete 2>/dev/null; rm -rf "$TMP"; }
touch "$TMP/stamp"; trap cleanup EXIT
start 8090 1800 28800; start 8091 3 28800; start 8092 100 6
sleep 1.5
B=http://127.0.0.1:8090
tok(){ grep -o 'name="_csrf" value="[^"]*"' "$1" | head -1 | sed 's/.*value="//;s/"//'; }
sid(){ awk '$6=="EXSESSID"{print $7}' "$1"; }
code(){ curl -s -o /dev/null -w '%{http_code}' "$@"; }
PW='Str0ng-Pass-2026'
register(){ # base jar name email pw [confirm] -> http code
  local base=$1 jar=$2; curl -s -c $jar -b $jar $base/register -o $TMP/r.html
  curl -s -c $jar -b $jar -o /dev/null -w '%{http_code}' --data-urlencode "_csrf=$(tok $TMP/r.html)" \
    --data-urlencode "name=$3" --data-urlencode "email=$4" --data-urlencode "password=$5" \
    --data-urlencode "password_confirm=${6:-$5}" $base/register; }
login(){ # base jar email pw
  curl -s -c $2 -b $2 $1/login -o $TMP/l.html
  curl -s -c $2 -b $2 -o /dev/null -w '%{http_code}' --data-urlencode "_csrf=$(tok $TMP/l.html)" \
    --data-urlencode "email=$3" --data-urlencode "password=$4" $1/login; }
addtxn(){ # jar token cat amount date note
  curl -s -b $1 -o /dev/null -w '%{http_code}' --data-urlencode "_csrf=$2" -d type=expense \
    --data-urlencode "category_id=$3" --data-urlencode "amount=$4" -d "txn_date=$5" --data-urlencode "note=$6" $B/transactions; }

echo "== هدرها و کوکی =="
curl -s -i $B/login -o $TMP/h.txt
for h in "Content-Security-Policy: default-src 'self'" "X-Frame-Options: DENY" "X-Content-Type-Options: nosniff" "Referrer-Policy" "Cache-Control: no-store"; do
  check "هدر $h" "grep -qiF -e \"$h\" $TMP/h.txt"; done
check "X-Powered-By حذف شده" "! grep -qi '^x-powered-by' $TMP/h.txt"
check "کوکی HttpOnly" "grep -i '^set-cookie: EXSESSID' $TMP/h.txt | grep -qi httponly"
check "کوکی SameSite=Lax" "grep -i '^set-cookie: EXSESSID' $TMP/h.txt | grep -qi 'samesite=lax'"
check "CSP بدون unsafe-inline" "! grep -i '^content-security-policy' $TMP/h.txt | grep -qi unsafe"

echo "== ثبت‌نام و اعتبارسنجی =="
check "رمز ضعیف (کوتاه) رد می‌شود" "[ \$(register $B $TMP/w1 Ali weak1@t.ir 'abc123') = 422 ]"
check "رمز بدون عدد رد می‌شود" "[ \$(register $B $TMP/w2 Ali weak2@t.ir 'onlyletterspass') = 422 ]"
check "تکرار رمز نامطابق رد می‌شود" "[ \$(register $B $TMP/w3 Ali weak3@t.ir $PW 'other-Pass-1') = 422 ]"
check "ایمیل نامعتبر رد می‌شود" "[ \$(register $B $TMP/w4 Ali not-an-email $PW) = 422 ]"
JA=$TMP/a; JB=$TMP/b
check "ثبت‌نام کاربر A موفق (303)" "[ \$(register $B $JA 'Ali' a@t.ir $PW) = 303 ]"
check "ایمیل تکراری رد می‌شود" "[ \$(register $B $TMP/dup Ali a@t.ir $PW) = 422 ]"
check "ثبت‌نام کاربر B موفق" "[ \$(register $B $JB 'Bob' b@t.ir $PW) = 303 ]"
check "رمز در دیتابیس هش bcrypt است" "[ \"\$(php -r '\$p=new PDO(\"sqlite:$DB_SQLITE_PATH\");echo substr(\$p->query(\"select password_hash from users limit 1\")->fetchColumn(),0,7);')\" = '\$2y\$12\$' ]"
check "رمز خام در دیتابیس/نشست‌ها نیست" "! grep -rqF -e '$PW' $DB_SQLITE_PATH storage/sessions"

echo "== CSRF =="
check "POST /login بدون توکن → 419" "[ \$(code -d email=a@t.ir -d password=x $B/login) = 419 ]"
check "POST /register با توکن جعلی → 419" "[ \$(code -d _csrf=bad -d name=x $B/register) = 419 ]"
curl -s -b $JA $B/transactions/create -o $TMP/c.html; TA=$(tok $TMP/c.html)
CAT_A=$(grep -o 'option value="[0-9]\+"' $TMP/c.html | head -1 | grep -o '[0-9]\+')
check "POST /transactions بدون توکن → 419" "[ \$(code -b $JA -d amount=1 $B/transactions) = 419 ]"
check "POST /logout بدون توکن → 419" "[ \$(code -b $JA -X POST $B/logout) = 419 ]"
check "GET /logout → 405" "[ \$(code -b $JA $B/logout) = 405 ]"
curl -s -b $JB $B/transactions/create -o $TMP/c2.html; TB=$(tok $TMP/c2.html)
check "توکن کاربر B روی نشست A کار نمی‌کند" "[ \$(code -b $JA -d _csrf=$TB -d amount=1 $B/transactions) = 419 ]"

echo "== اعتبارسنجی تراکنش =="
check "مبلغ صفر رد می‌شود" "[ \$(addtxn $JA $TA $CAT_A 0 2026-11-20 x) = 422 ]"
check "مبلغ منفی/متن رد می‌شود" "[ \$(addtxn $JA $TA $CAT_A -5abc 2026-11-20 x) = 422 ]"
check "تاریخ ناموجود (2026-02-31) رد می‌شود" "[ \$(addtxn $JA $TA $CAT_A 100 2026-02-31 x) = 422 ]"
check "دستهٔ ناموجود رد می‌شود" "[ \$(addtxn $JA $TA 999999 100 2026-11-20 x) = 422 ]"
check "ثبت معتبر با XSS در توضیح (303)" "[ \$(addtxn $JA $TA $CAT_A 1500 2026-11-20 '<script>alert(1)</script>') = 303 ]"
check "ارقام فارسی در مبلغ پذیرفته می‌شود" "[ \$(addtxn $JA $TA $CAT_A '۱۵٬۰۰۰' 2026-11-21 fa) = 303 ]"
check "مبلغ فارسی ۱۵٬۰۰۰ ذخیره شد (15000)" "curl -s -b $JA $B/transactions | grep -q '15,000'"

echo "== XSS =="
curl -s -b $JA $B/transactions -o $TMP/list.html
check "توضیح به‌صورت escape شده درج شد" "grep -q '&lt;script&gt;alert(1)&lt;/script&gt;' $TMP/list.html"
check "تگ script خام در خروجی نیست" "! grep -q '<script>alert(1)' $TMP/list.html"
curl -s -b $JA $B/ -o $TMP/dash.html
check "داشبورد 200 و داده نمودار در data-attribute" "grep -q 'data-chart=' $TMP/dash.html"

echo "== IDOR (دسترسی به داده دیگران) =="
TID=$(grep -o '/transactions/[0-9]\+/edit' $TMP/list.html | head -1 | grep -o '[0-9]\+')
check "B نمی‌تواند تراکنش A را ببیند/ویرایش کند (404)" "[ \$(code -b $JB $B/transactions/$TID/edit) = 404 ]"
check "B نمی‌تواند تراکنش A را حذف کند (404)" "[ \$(code -b $JB -d _csrf=$TB $B/transactions/$TID/delete) = 404 ]"
check "B نمی‌تواند تراکنش A را به‌روزرسانی کند (404)" "[ \$(code -b $JB -d _csrf=$TB -d type=expense -d amount=1 $B/transactions/$TID/update) = 404 ]"
check "تراکنش A هنوز سالم است" "curl -s -b $JA $B/transactions | grep -q '/transactions/$TID/edit'"
check "B نمی‌تواند از دستهٔ A استفاده کند (422)" "[ \$(addtxn $JB $TB $CAT_A 100 2026-11-20 x) = 422 ]"
check "B نمی‌تواند دستهٔ A را حذف کند (404)" "[ \$(code -b $JB -d _csrf=$TB $B/categories/$CAT_A/delete) = 404 ]"
check "لیست B تراکنش A را نشان نمی‌دهد" "! curl -s -b $JB $B/transactions | grep -q '/transactions/$TID/edit'"

echo "== SQL Injection =="
check "فیلتر category با payload تزریق → بدون خطا" "[ \$(code -b $JA \"$B/transactions?category=1%20OR%201=1\") = 200 ]"
check "فیلتر month با payload → بدون خطا" "[ \$(code -b $JA \"$B/transactions?month=2026-11'--\") = 200 ]"
check "ورود با ' OR '1'='1 → 401 نه 500" "[ \$(login $B $TMP/sq \"' OR '1'='1\" x) = 401 ]"
check "ورود با ایمیل تزریقی هیچ‌وقت موفق نمی‌شود" "[ \$(login $B $TMP/sq2 \"a@t.ir' --\" \"\$PW\") = 401 ]"

echo "== ورود، قفل brute-force، Session Fixation =="
check "رمز اشتباه → 401" "[ \$(login $B $TMP/x1 a@t.ir wrong-pass) = 401 ]"
J=$TMP/fx; curl -s -c $J -b $J $B/login -o $TMP/l.html; OLD=$(sid $J)
curl -s -c $J -b $J -o /dev/null --data-urlencode "_csrf=$(tok $TMP/l.html)" --data-urlencode email=b@t.ir --data-urlencode "password=$PW" $B/login
NEW=$(sid $J)
[ -n "$OLD" ] && [ "$OLD" != "$NEW" ] && echo "گزارش: شناسهٔ نشست پس از ورود تغییر کرد" || echo "گزارش: شناسهٔ نشست پس از ورود تغییر نکرد"
check "شناسه پس از ورود تغییر کرد" "[ -n '$NEW' ] && [ '$OLD' != '$NEW' ]"
check "شناسهٔ قبلی دسترسی ندارد" "[ \$(code -H 'Cookie: EXSESSID=$OLD' $B/) = 303 ]"
check "شناسهٔ جدید دسترسی دارد" "[ \$(code -b $J $B/) = 200 ]"
FORGED=abcdef0123456789abcdef0123456789
curl -s -i -H "Cookie: EXSESSID=$FORGED" $B/login -o $TMP/f.txt
check "شناسهٔ ساختگی (strict mode) نپذیرفته شد" "grep -i '^set-cookie: EXSESSID=' $TMP/f.txt | grep -qv $FORGED"
for i in 1 2 3 4; do login $B $TMP/bf a@t.ir wrong$i >/dev/null; done
check "پس از ۵ تلاش ناموفق، رمز درست هم قفل می‌شود (429)" "[ \$(login $B $TMP/bf a@t.ir \"\$PW\") = 429 ]"
check "کاربر دیگر (ایمیل دیگر) قفل نشده" "[ \$(login $B $TMP/okb b@t.ir \"\$PW\") = 303 ]"
check "خروج با POST+توکن" "curl -s -b $JB $B/ -o $TMP/d.html; [ \$(code -b $JB -c $JB -d _csrf=\$(tok $TMP/d.html) $B/logout) = 303 ]"
check "نشست قبل از خروج بی‌اعتبار شد" "[ \$(code -b $JB $B/) = 303 ]"

echo "== دسترسی به فایل‌های داخلی =="
check "config از بیرون در دسترس نیست" "! curl -s --path-as-is $B/../config/config.php | grep -q APP_DEBUG"
check "/storage/database.sqlite در دسترس نیست" "[ \$(code $B/storage/database.sqlite) = 404 ]"
check "/app/Core/Database.php در دسترس نیست" "[ \$(code $B/app/Core/Database.php) = 404 ]"
check "صفحهٔ ناموجود → 404" "[ \$(code $B/nope) = 404 ]"
check "صفحهٔ محافظت‌شده بدون ورود → ریدایرکت" "[ \$(code $B/transactions) = 303 ]"
check "پارامتر month نامعتبر خطا نمی‌دهد" "[ \$(code -b $JA \"$B/?month=abc\") = 200 ]"

echo "== صفحه‌بندی =="
for i in $(seq 1 11); do addtxn $JA $TA $CAT_A $((i*10)) 2026-10-0$((i%9+1)) "n$i" >/dev/null; done
check "صفحهٔ ۲ وجود دارد" "curl -s -b $JA '$B/transactions?page=2' | grep -q 'از 2'"
check "page خارج از محدوده خطا نمی‌دهد" "[ \$(code -b $JA '$B/transactions?page=999') = 200 ]"

echo "== انقضای نشست =="
B2=http://127.0.0.1:8091; J=$TMP/i1; register $B2 $J Idle idle@t.ir $PW >/dev/null
check "بی‌فعالیتی: فوراً معتبر" "[ \$(code -b $J -c $J $B2/) = 200 ]"
sleep 4
check "بی‌فعالیتی: پس از ۴ ثانیه سکوت ریدایرکت به ورود" "[ \$(code -b $J -c $J $B2/) = 303 ]"
check "پیام انقضا نشان داده می‌شود" "curl -s -b $J -c $J $B2/login | grep -q 'بی‌فعالیتی'"
B3=http://127.0.0.1:8092; J=$TMP/m1; register $B3 $J Max max@t.ir $PW >/dev/null
for i in 1 2 3; do sleep 2; code -b $J -c $J $B3/ >/dev/null; done
sleep 1.5
check "حداکثر عمر: با فعالیت پیوسته هم پس از ۶ ثانیه منقضی می‌شود" "[ \$(code -b $J -c $J $B3/) = 303 ]"
check "پیام حداکثر عمر" "curl -s -b $J -c $J $B3/login | grep -q 'مدت مجاز'"

echo; echo "نتیجه: $PASS قبول، $FAIL رد"; [ $FAIL -eq 0 ]
