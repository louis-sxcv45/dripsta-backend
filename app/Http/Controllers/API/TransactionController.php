<?php

namespace App\Http\Controllers\API;

use App\Models\Transaction;
use Illuminate\Http\Request;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\TransactionItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redis;

class TransactionController extends Controller
{
    //
    public function all(Request $request) {
        $id = $request->input('id');
        $status = $request->input('status');
        $limit = $request->input('limit', 10);

        if ($id) {
            $transaction = Transaction::with([
                'items.product'
            ])->find($id);

            if ($transaction) {
                return ResponseFormatter::success([
                    $transaction,
                    'Transaction Data Successfully Retrieved'
                ]);
            } else {
                return ResponseFormatter::error([
                    null,
                    'Transaction Data Not Found'
                ], 404);
            }
        }

        $transaction = Transaction::with([
            'items.product'
        ])->where('users_id', Auth::user()->id);


        if ($status) {
            $transaction -> where('status', $status);
        }
        
        $data = $transaction->paginate($limit);

        if ($data->isEmpty()){
            return ResponseFormatter::error([
                    null,
                    'Transaction Data Not Found'
                ], 404
            );
        }

        return ResponseFormatter::success(
            $data,
            'List Transaction Data Has been get'
        );
    }
    
    public function checkout(Request $request) {
        $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'exists:products,id', //gunanya biar ngecek data nya ada atau tidak berdasarkan id
            'total_price' => 'required',
            'shipping_price' => 'required',
            'status' => 'required|in:PENDING, SUCCESS, CANCELLED, FAILED, SHIPPING, SHIPPED'
        ]);

        $transaction = Transaction::create([
            'users_id' => Auth::user()->id,
            'address' => $request->address,
            'total_price' => $request->total_price,
            'shipping_price' => $request->shipping_price,
            'status' => $request->status
        ]);

        foreach($request->items as $product) { ///$request->items berasal dari request body (data yang dikirim user dari frontend/API).
            TransactionItem::create([
                'users_id' => Auth::user()->id,
                'products_id' => $product['id'],
                'transactions_id' => $transaction->id,
                'quantity' => $product['quantity']
            ]);
        } /*
            * Berguna untuk memasukkan data item product yang dibeli 
            * setelah data transaction dibuat
            * Karena items berupa array, maka perlu di-looping dengan foreach
        */


        return ResponseFormatter::success(
            $transaction->load('items.product'), // load() dipakai untuk eager loading agar transaksi langsung memuat relasi items & product tanpa query ulang lagi
            'Checkout Successfully'
        );
    }
}
