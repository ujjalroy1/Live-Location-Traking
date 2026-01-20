<?php

namespace App\Http\Controllers;

use App\Events\LocationUpdated;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    //
public function index() {
        return view('location-tracker');
    }

    public function update(Request $request) {
        $validated = $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        broadcast(new LocationUpdated(
            session()->getId(),
            $validated['latitude'],
            $validated['longitude']
        ))->toOthers();

        return response()->json(['success' => true]);
    }
}
