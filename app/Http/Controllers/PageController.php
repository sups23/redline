<?php

namespace App\Http\Controllers;

use App\Models\HospitalRequest;

class PageController extends Controller
{
    public function index(){
        return view('pages.index');
    }

    public function events(){
        return view('pages.events');
    }

    public function donate(){
        return view('pages.donate');
    }

    public function why_donate(){
        return view('pages.why_donate');
    }

    public function about(){
        return view('pages.about');
    }

    public function donate_form(){
        return view('pages.donate_form');
    }

    public function request_blood(){
        return view('pages.request_blood');
    }

    public function live_update()
    {
        $today = today();
        $requests = HospitalRequest::query()
            ->whereBetween('blood_needed_on', [$today->toDateString(), $today->copy()->addDays(29)->toDateString()])
            ->selectRaw('blood_group, SUM(unit) AS units, MIN(blood_needed_on) AS earliest_date')
            ->groupBy('blood_group')
            ->orderBy('earliest_date')
            ->orderBy('blood_group')
            ->get();

        return view('pages.live_update', ['requests' => $requests]);
    }

}
