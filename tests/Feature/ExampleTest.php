<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}














/*
<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard()
    {
        $totalBooks = Book::count();
        $totalMembers = User::where('role', 'student')->count();
        $activeTransactions = Transaction::where('status', 'borrowed')->count();

        return view('admin.dashboard', compact('totalBooks', 'totalMembers', 'activeTransactions'));
    }

    // --- Books Management ---
    public function books()
    {
        $books = Book::all();
        return view('admin.books.index', compact('books'));
    }

    public function createBook()
    {
        return view('admin.books.create');
    }

    public function storeBook(Request $request)
    {
        $request->validate([
            'title' => 'required',
            'author' => 'required',
            'publisher' => 'required',
            'year' => 'required|integer',
            'stock' => 'required|integer',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        $data = $request->all();
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('books', 'public');
        }

        Book::create($data);

        return redirect()->route('admin.books')->with('success', 'Book created successfully.');
    }

    public function editBook(Book $book)
    {
        return view('admin.books.edit', compact('book'));
    }

    public function updateBook(Request $request, Book $book)
    {
        $request->validate([
            'title' => 'required',
            'author' => 'required',
            'publisher' => 'required',
            'year' => 'required|integer',
            'stock' => 'required|integer',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        $data = $request->all();
        if ($request->hasFile('image')) {
            if ($book->image && \Illuminate\Support\Facades\Storage::disk('public')->exists($book->image)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($book->image);
            }
            $data['image'] = $request->file('image')->store('books', 'public');
        }

        $book->update($data);

        return redirect()->route('admin.books')->with('success', 'Book updated successfully.');
    }

    public function destroyBook(Book $book)
    {
        $book->delete();
        return redirect()->route('admin.books')->with('success', 'Book deleted successfully.');
    }

    // --- Members Management ---
    public function members()
    {
        $members = User::where('role', 'student')->get();
        return view('admin.members.index', compact('members'));
    }

    public function createMember()
    {
        return view('admin.members.create');
    }

    public function storeMember(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'nisn' => 'required|numeric|digits_between:1,10|unique:users,nisn',
            'password' => 'required|string|min:8|confirmed',
            'address' => 'nullable|string',
            'phone' => 'nullable|string',
        ], [
            'nisn.numeric' => 'NISN hanya boleh berupa angka.',
            'nisn.digits_between' => 'NISN maksimal 10 angka.',
            'nisn.unique' => 'NISN tersebut sudah terdaftar.',
        ]);

        User::create([
            'name' => $request->name,
            'nisn' => $request->nisn,
            'email' => $request->nisn . '@student.com', // Auto-generated dummy email since DB requires email
            'password' => bcrypt($request->password),
            'role' => 'student',
            'address' => $request->address,
            'phone' => $request->phone,
        ]);

        return redirect()->route('admin.members')->with('success', 'Akun siswa berhasil dibuat.');
    }

    public function destroyMember(User $user)
    {
        if ($user->role !== 'student') {
            return back()->with('error', 'Cannot delete admin.');
        }
        $user->delete();
        return redirect()->route('admin.members')->with('success', 'Member removed successfully.');
    }

    // --- Transactions ---
    public function transactions()
    {
        $transactions = Transaction::with(['user', 'book'])->latest()->get();
        return view('admin.transactions.index', compact('transactions'));
    }
}
