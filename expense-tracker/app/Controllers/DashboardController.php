<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Request};
use App\Models\Transaction;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $uid = (int)Auth::id();
        $month = Request::query('month');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = date('Y-m');
        }
        $start = new \DateTimeImmutable($month . '-01');
        $from = $start->format('Y-m-d');
        $to = $start->modify('first day of next month')->format('Y-m-d');

        $totals = Transaction::totals($uid, $from, $to);
        $byCategory = Transaction::expenseByCategory($uid, $from, $to);

        // نمودار ۶ ماهِ منتهی به ماه انتخابی
        $labels = $income = $expense = [];
        $series = Transaction::monthlySeries($uid, $start->modify('-5 months')->format('Y-m-d'), $to);
        for ($i = 5; $i >= 0; $i--) {
            $key = $start->modify("-$i months")->format('Y-m');
            $labels[] = $key;
            $income[] = $series[$key]['income'] ?? 0;
            $expense[] = $series[$key]['expense'] ?? 0;
        }

        $this->view('dashboard/index', [
            'title'    => 'داشبورد',
            'month'    => $month,
            'totals'   => $totals,
            'balance'  => $totals['income'] - $totals['expense'],
            'recent'   => Transaction::recent($uid, 5),
            'pieChart' => ['type' => 'doughnut', 'labels' => array_column($byCategory, 'name'),
                           'datasets' => [['label' => 'هزینه', 'data' => array_map('intval', array_column($byCategory, 'total'))]]],
            'barChart' => ['type' => 'bar', 'labels' => $labels,
                           'datasets' => [['label' => 'درآمد', 'data' => $income], ['label' => 'هزینه', 'data' => $expense]]],
        ]);
    }
}
