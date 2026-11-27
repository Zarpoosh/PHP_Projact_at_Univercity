<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Config, Controller, Request, Session, Validator};
use App\Models\{Category, Transaction};

final class TransactionController extends Controller
{
    private const RULES = [
        'type'        => ['required', 'in:income,expense'],
        'amount'      => ['required', 'int', 'min_val:1', 'max_val:999999999999'],
        'category_id' => ['required', 'int'],
        'txn_date'    => ['required', 'date'],
        'note'        => ['max:255'],
    ];
    private const LABELS = ['type' => 'نوع', 'amount' => 'مبلغ', 'category_id' => 'دسته', 'txn_date' => 'تاریخ', 'note' => 'توضیح'];

    public function index(): void
    {
        $uid = (int)Auth::id();
        $month = Request::query('month');
        $type = Request::query('type');
        $cat = Request::query('category');

        $filters = [];
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $s = new \DateTimeImmutable($month . '-01');
            $filters['from'] = $s->format('Y-m-d');
            $filters['to'] = $s->modify('first day of next month')->format('Y-m-d');
        } else {
            $month = '';
        }
        if (in_array($type, ['income', 'expense'], true)) { $filters['type'] = $type; } else { $type = ''; }
        if (ctype_digit($cat) && $cat !== '') { $filters['category_id'] = (int)$cat; } else { $cat = ''; }

        $page = ctype_digit(Request::query('page', '1')) ? (int)Request::query('page', '1') : 1;
        $result = Transaction::paginate($uid, $filters, $page, (int)Config::get('per_page'));

        $this->view('transactions/index', [
            'title'      => 'تراکنش‌ها',
            'result'     => $result,
            'categories' => Category::allForUser($uid),
            'filters'    => ['month' => $month, 'type' => $type, 'category' => $cat],
        ]);
    }

    public function create(): void
    {
        $this->form(['type' => 'expense', 'txn_date' => date('Y-m-d')], [], 'ثبت تراکنش جدید', '/transactions');
    }

    public function store(): void
    {
        $uid = (int)Auth::id();
        [$data, $errors] = $this->validated($uid);
        if ($errors) {
            $this->form($data, $errors, 'ثبت تراکنش جدید', '/transactions', 422);
        }
        Transaction::create($uid, $data);
        Session::flash('success', 'تراکنش ثبت شد.');
        $this->redirect('/transactions');
    }

    public function edit(int $id): void
    {
        $txn = Transaction::findForUser($id, (int)Auth::id()) ?? self::abort(404);
        $this->form($txn, [], 'ویرایش تراکنش', "/transactions/$id/update");
    }

    public function update(int $id): void
    {
        $uid = (int)Auth::id();
        Transaction::findForUser($id, $uid) ?? self::abort(404);   // مالکیت بررسی می‌شود
        [$data, $errors] = $this->validated($uid);
        if ($errors) {
            $this->form($data, $errors, 'ویرایش تراکنش', "/transactions/$id/update", 422);
        }
        Transaction::update($id, $uid, $data);
        Session::flash('success', 'تراکنش ویرایش شد.');
        $this->redirect('/transactions');
    }

    public function destroy(int $id): void
    {
        $uid = (int)Auth::id();
        Transaction::findForUser($id, $uid) ?? self::abort(404);
        Transaction::delete($id, $uid);
        Session::flash('success', 'تراکنش حذف شد.');
        $this->redirect('/transactions');
    }

    /** @return array{0: array, 1: array} */
    private function validated(int $uid): array
    {
        [$data, $errors] = Validator::validate(
            Request::postAll(array_keys(self::RULES)), self::RULES, self::LABELS);
        // دسته باید متعلق به همین کاربر باشد
        if (!isset($errors['category_id']) && Category::findForUser((int)$data['category_id'], $uid) === null) {
            $errors['category_id'] = 'دستهٔ انتخاب‌شده معتبر نیست.';
        }
        $data['amount'] = (int)$data['amount'];
        $data['category_id'] = (int)$data['category_id'];
        return [$data, $errors];
    }

    private function form(array $txn, array $errors, string $heading, string $action, int $status = 200): never
    {
        $this->view('transactions/form', [
            'title' => $heading, 'heading' => $heading, 'action' => $action,
            'txn' => $txn, 'errors' => $errors,
            'categories' => Category::allForUser((int)Auth::id()),
        ], $status);
    }
}
