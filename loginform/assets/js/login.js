const form = document.getElementById('loginForm');
const submitBtn = document.getElementById('submitBtn');
const message = document.getElementById('message');
const passInput = document.getElementById('password');
const togglePass = document.getElementById('togglePass');

function showMessage(text, type = 'error') {
    message.textContent = text;
    message.className = `message ${type} show`;
}

function setLoading(isLoading) {
    submitBtn.disabled = isLoading;
    submitBtn.textContent = isLoading ? 'در حال ورود...' : 'ورود';
}

togglePass.addEventListener('click', () => {
    const isHidden = passInput.type === 'password';
    passInput.type = isHidden ? 'text' : 'password';
    togglePass.textContent = isHidden ? '🙈' : '👁';
});

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    message.className = 'message';
    setLoading(true);

    try {
        const res = await fetch('api/login.php', {
            method: 'POST',
            body: new FormData(form),
        });
        const data = await res.json();

        if (data.success) {
            showMessage('ورود موفق! در حال انتقال...', 'success');
            window.location.href = data.redirect;
        } else {
            showMessage(data.message);
            setLoading(false);
        }
    } catch {
        showMessage('خطا در ارتباط با سرور.');
        setLoading(false);
    }
});

// اضافه کن: اگه قبلا لاگین کرده، مستقیم برو داشبورد (آخر فایل)
fetch('api/me.php').then((res) => {
    if (res.ok) window.location.href = 'dashboard.html';
});