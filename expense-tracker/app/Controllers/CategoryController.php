<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Request, Session, Validator};
use App\Models\Category;

final class CategoryController extends Controller
{
    public function index(): void
    {
        $this->list([], []);
    }

    public function store(): void
    {
        $uid = (int)Auth::id();
        [$data, $errors] = Validator::validate(Request::postAll(['name']),
            ['name' => ['required', 'min:2', 'max:40']], ['name' => 'نام دسته']);
        if (!$errors && Category::nameExists($uid, $data['name'])) {
            $errors['name'] = 'این دسته قبلاً وجود دارد.';
        }
        if ($errors) {
            $this->list($data, $errors, 422);
        }
        Category::create($uid, $data['name']);
        Session::flash('success', 'دسته اضافه شد.');
        $this->redirect('/categories');
    }

    public function destroy(int $id): void
    {
        $uid = (int)Auth::id();
        Category::findForUser($id, $uid) ?? self::abort(404);
        if (Category::countTransactions($id, $uid) > 0) {
            Session::flash('error', 'این دسته تراکنش دارد و قابل حذف نیست.');
        } else {
            Category::delete($id, $uid);
            Session::flash('success', 'دسته حذف شد.');
        }
        $this->redirect('/categories');
    }

    private function list(array $old, array $errors, int $status = 200): never
    {
        $this->view('categories/index', [
            'title' => 'دسته‌ها', 'categories' => Category::allForUser((int)Auth::id()),
            'old' => $old, 'errors' => $errors,
        ], $status);
    }
}
