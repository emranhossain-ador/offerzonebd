<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderList;
use App\Models\SimPackages;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $data = [];
        $data['title'] = 'Dashboard';
        $data['customer'] = User::query()->where('role', 'user')->count('id');
        $data['recentOrders'] = OrderList::with('sim_package')->with('gaming_package')->latest()->take(10)->get();
        $data['totalPack'] = SimPackages::count('id');
        $data['totalOrders'] = OrderList::count();

        $data['bestSellingSimProducts'] = OrderList::query()
            ->select('sim_package_id')
            ->selectRaw('COUNT(*) as total_sales')
            ->where('sim_package_id', '!=', null)
            ->groupBy('sim_package_id')
            ->orderBy('total_sales', 'desc')
            ->take(5)
            ->get();

        return view('backend.pages.dashboard', $data);
    }


    public function customers()
    {
        $data = [];
        $data['title'] = 'Customer List';
        return view('backend.pages.customer-list', $data);
    }


}
