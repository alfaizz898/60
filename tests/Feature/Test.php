<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $type = $request->input('login_type', 'admin');

        if ($type === 'student') {
            $credentials = $request->validate([
                'nisn' => ['required', 'string'],
                'password' => ['required'],
            ]);

            if (Auth::attempt($credentials)) {
                $request->session()->regenerate();
                return redirect()->intended('student/dashboard');
            }

            return back()->withErrors([
                'nisn' => 'The provided credentials do not match our records.',
            ])->onlyInput('nisn')->withInput(['login_type' => 'student']);
        }

        // Default to Admin/Email login
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            if (Auth::user()->role === 'admin') {
                return redirect()->intended('admin/dashboard');
            }

            // Fallback if a non-admin tries to login via admin form (though email login works for anyone with email)
            // But we prefer students to use NISN.
            // For now, let's allow it but redirect correctly.
            return redirect()->intended('student/dashboard');
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email')->withInput(['login_type' => 'admin']);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}















/*
<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentController extends Controller
{
    public function dashboard()
    {
        $topBooks = Book::withCount('transactions')
            ->orderByDesc('transactions_count')
            ->take(3)
            ->get();

        $books = Book::latest()->get();

        return view('student.dashboard', compact('books', 'topBooks'));
    }

    public function borrow(Book $book)
    {
        // Check if user already borrowed this book and not returned
        $existingLoan = Transaction::where('user_id', Auth::id())
            ->where('book_id', $book->id)
            ->where('status', 'borrowed')
            ->first();

        if ($existingLoan) {
            return back()->with('error', 'You have already borrowed this book.');
        }

        if ($book->stock < 1) {
            return back()->with('error', 'Book is out of stock.');
        }

        Transaction::create([
            'user_id' => Auth::id(),
            'book_id' => $book->id,
            'borrow_date' => now(),
            'status' => 'borrowed',
        ]);

        $book->decrement('stock');

        return redirect()->route('student.my-books')->with('success', 'Book borrowed successfully.');
    }

    public function myBooks()
    {
        $transactions = Transaction::where('user_id', Auth::id())
            ->with('book')
            ->latest()
            ->get();

        return view('student.my-books', compact('transactions'));
    }

    public function returnBook(Transaction $transaction)
    {
        if ($transaction->user_id !== Auth::id()) {
            return abort(403);
        }

        if ($transaction->status === 'returned') {
            return back()->with('error', 'Book already returned.');
        }

        $transaction->update([
            'return_date' => now(),
            'status' => 'returned',
        ]);

        $transaction->book->increment('stock');

        return back()->with('success', 'Book returned successfully.');
    }

    public function readBook(Transaction $transaction)
    {
        if ($transaction->user_id !== Auth::id()) {
            return abort(403);
        }

        if ($transaction->status === 'returned') {
            return redirect()->route('student.my-books')->with('error', 'Kamu sudah mengembalikan buku ini, batas waktu baca telah habis.');
        }

        return view('student.read', compact('transaction'));
    }
}
