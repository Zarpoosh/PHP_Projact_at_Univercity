<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Config, Controller, Request, Session, Validator};
use App\Models\{Category, LoginAttempt, User};

final class AuthController extends Controller
{
    /** هش ساختگی: وقتی ایمیل وجود ندارد هم password_verify اجرا می‌شود (جلوگیری از تفاوت زمانی) */
    private const DUMMY_HASH = '$2y$12$SKgSqNtJf0yPuy7o1kc./.r8hFfwhs80O9mJqH3qhif2D31xOLCri';

    public function showLogin(): void
    {
        $this->view('auth/login', ['title' => 'ورود', 'old' => [], 'errors' => []]);
    }

    public function login(): void
    {
        $email = strtolower(Request::post('email'));
        $password = (string)($_POST['password'] ?? '');
        $ip = Request::ip();
        $ctx = ['title' => 'ورود', 'old' => ['email' => $email], 'errors' => []];

        if (LoginAttempt::isLocked($email, $ip)) {
            $minutes = (int)ceil(Config::get('security.lockout_seconds') / 60);
            $ctx['errors']['form'] = "تلاش‌های ناموفق زیاد بود. حدود $minutes دقیقه بعد دوباره تلاش کنید.";
            $this->view('auth/login', $ctx, 429);
        }

        $user = $email !== '' ? User::findByEmail($email) : null;
        $ok = password_verify($password, $user['password_hash'] ?? self::DUMMY_HASH);

        if ($user === null || !$ok) {
            LoginAttempt::recordFailure($email, $ip);
            $ctx['errors']['form'] = 'ایمیل یا رمز عبور اشتباه است.';   // پیام یکسان؛ افشای وجود حساب ممکن نیست
            $this->view('auth/login', $ctx, 401);
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT, ['cost' => 12])) {
            User::updateHash((int)$user['id'], Auth::hash($password));
        }
        LoginAttempt::clear($email);
        Auth::login($user);
        $this->redirect('/');
    }

    public function showRegister(): void
    {
        $this->view('auth/register', ['title' => 'ثبت‌نام', 'old' => [], 'errors' => []]);
    }

    public function register(): void
    {
        $input = ['name' => Request::post('name'), 'email' => Request::post('email'),
                  'password' => (string)($_POST['password'] ?? ''), 'password_confirm' => (string)($_POST['password_confirm'] ?? '')];
        [$clean, $errors] = Validator::validate($input, [
            'name'             => ['required', 'min:2', 'max:60'],
            'email'            => ['required', 'email', 'max:190'],
            'password'         => ['required', 'min:' . Config::get('security.min_password_length'), 'max:128', 'password'],
            'password_confirm' => ['required', 'same:password'],
        ], ['name' => 'نام', 'email' => 'ایمیل', 'password' => 'رمز عبور', 'password_confirm' => 'تکرار رمز']);

        if (!isset($errors['email']) && User::findByEmail($clean['email']) !== null) {
            $errors['email'] = 'این ایمیل قبلاً ثبت شده است.';
        }
        if ($errors) {
            $this->view('auth/register', ['title' => 'ثبت‌نام', 'old' => ['name' => $clean['name'], 'email' => $clean['email']], 'errors' => $errors], 422);
        }

        $user = \App\Core\Database::transaction(function () use ($clean) {
            $id = User::create($clean['name'], $clean['email'], Auth::hash($clean['password']));
            Category::seedDefaults($id);
            return User::find($id);
        });
        Auth::login($user);
        Session::flash('success', 'ثبت‌نام انجام شد. خوش آمدید!');
        $this->redirect('/');
    }

    public function logout(): void
    {
        Auth::logout();
        Session::flash('success', 'با موفقیت خارج شدید.');
        $this->redirect('/login');
    }
}
