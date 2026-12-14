<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\Review;
use App\Models\Produk;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('home', [
            'title' => 'GoMaggot',
        ]);
    }

    public function storeFeedback(Request $request)
    {
        $request->validate([
            'review'        => 'nullable|string',
            'condition'     => 'nullable|string',
            'quality'       => 'nullable|string',
            'photo'         => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'video'         => 'nullable|mimetypes:video/mp4,video/quicktime,video/x-msvideo|max:20000',
            'rating_produk' => 'nullable|integer|min:1|max:5',
            'rating_seller' => 'nullable|integer|min:1|max:5',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = \App\Support\Cdn::store($request->file('photo'), 'reviews/photos');
        }

        $videoPath = null;
        if ($request->hasFile('video')) {
            $videoPath = \App\Support\Cdn::store($request->file('video'), 'reviews/videos');
        }

        // ✅ Ini sudah benar - pakai $request->user()
        $user = $request->user();

        $idPengguna = $user->id_pengguna;

        if (!$idPengguna) {
            $idPengguna = 'PG' . str_pad($user->id, 3, '0', STR_PAD_LEFT);

            DB::table('pengguna')->updateOrInsert(
                ['id_pengguna' => $idPengguna],
                [
                    'username' => $user->name,
                    'email'    => $user->email,
                    'password' => $user->password,
                ]
            );

            $user->id_pengguna = $idPengguna;
            $user->save();
        }

        $produk = Produk::first();
        if (!$produk) {
            return back()->withErrors('Belum ada data produk di sistem. Tambahkan produk dulu sebelum mengirim review.');
        }

        $idProduk = $request->input('id_produk', $produk->id_produk);
        $tampilkanUsername = $request->has('username-toggle') ? '1' : '0';

        // ✅ PERBAIKI - Generate ID dengan benar
        $lastReview = Review::orderBy('id_review', 'desc')->first();
        if (!$lastReview) {
            $idReview = 'REV001';
        } else {
            $lastIdNumber = intval(substr($lastReview->id_review, 3));
            $idReview = 'REV' . str_pad($lastIdNumber + 1, 3, '0', STR_PAD_LEFT);
        }

        Review::create([
            'id_review'           => $idReview,
            'id_pengguna'         => $idPengguna,
            'id_produk'           => $idProduk,
            'komentar'            => $request->input('review'),
            'foto'                => $photoPath,
            'video'               => $videoPath,
            'kualitas'            => $request->input('quality'),
            'kegunaan'            => $request->input('condition'),
            'tampilkan_username'  => $tampilkanUsername,
            'rating_seller'       => $request->input('rating_seller', 0),
            'tanggal_review'      => now()->toDateString(),
            'status'              => 'pending',
        ]);

        return back()->with('success', 'Terima kasih! Feedback kamu sudah terkirim 🙌');
    }
}