<?php

namespace App\Http\Controllers;

use App\Models\{Order, SupportRequest};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SupportController extends Controller
{
    public function index(Request $request)
    {
        $tickets = SupportRequest::with('order')->where('user_id', $request->user()->id)->latest()->paginate(10);
        $orders = Order::where('user_id', $request->user()->id)->latest()->limit(100)->get();
        return view('shop.support', compact('tickets', 'orders'));
    }
    public function store(Request $request)
    {
        $data = $request->validate(['type' => 'required|in:support,return', 'subject' => 'required|string|max:150',
            'message' => 'required|string|min:10|max:5000',
            'order_id' => ['nullable', 'required_if:type,return', Rule::exists('orders', 'id')->where('user_id', $request->user()->id)]]);
        if ($data['type'] === 'return' && Order::whereKey($data['order_id'])->where('user_id', $request->user()->id)->value('status') !== 'delivered') {
            throw ValidationException::withMessages(['order_id' => 'Return requests require a delivered order.']);
        }
        SupportRequest::create($data + ['user_id' => $request->user()->id, 'status' => 'open']);
        return back()->with('success', 'Your request has been saved. Follow our response here.');
    }
    public function adminIndex()
    {
        $tickets = SupportRequest::with(['user', 'order'])->latest()->paginate(20);
        return view('admin.support', compact('tickets'));
    }
    public function respond(Request $request, SupportRequest $ticket)
    {
        $data = $request->validate(['status' => 'required|in:open,reviewing,resolved,rejected', 'response' => 'required|string|max:5000']);
        $ticket->update($data);
        return back()->with('success', 'Response saved for the customer.');
    }
}
