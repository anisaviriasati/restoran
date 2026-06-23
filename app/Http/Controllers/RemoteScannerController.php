<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

use Illuminate\Support\Facades\Cache;

class RemoteScannerController extends Controller
{
    public function index()
    {
        return Inertia::render('Staff/MobileScanner');
    }

    public function broadcast(Request $request)
    {
        $request->validate([
            'barcode' => 'required|string',
            'pairing_code' => 'required|string',
        ]);

        // Look up barcode in database (only products table has barcode column)
        $product = \App\Models\Product::where('barcode', $request->barcode)->first();
        $productName = null;

        if ($product) {
            $productName = $product->productname;
        }

        if (!$productName) {
            return response()->json([
                'status' => 'error',
                'message' => 'Produk tidak ditemukan!'
            ]);
        }

        // Fail-safe cache fallback
        $cacheKey = "scans.{$request->pairing_code}";
        $scans = Cache::get($cacheKey, []);
        $scans[] = [
            'barcode' => $request->barcode,
            'timestamp' => now()->timestamp,
        ];
        Cache::put($cacheKey, $scans, 60);

        \App\Events\RemoteStaffScanned::dispatch(
            $request->pairing_code,
            $request->barcode
        );
        
        return response()->json([
            'status' => 'success',
            'product_name' => $productName
        ]);
    }

    public function poll($pairing_code)
    {
        $cacheKey = "scans.{$pairing_code}";
        $scans = Cache::get($cacheKey, []);
        
        Cache::forget($cacheKey);
        
        return response()->json(['scans' => $scans]);
    }
}
