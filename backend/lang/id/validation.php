<?php

/*
|--------------------------------------------------------------------------
| Pesan validasi Bahasa Indonesia
|--------------------------------------------------------------------------
| Aktif karena di .env:  APP_LOCALE=id
| Hanya aturan yang dipakai di project ini yang diterjemahkan. Aturan lain
| otomatis memakai pesan bahasa Inggris bawaan (APP_FALLBACK_LOCALE=en).
*/

return [
    'after_or_equal' => ':Attribute harus tanggal setelah atau sama dengan :date.',
    'alpha_dash' => ':Attribute hanya boleh berisi huruf, angka, tanda - dan _.',
    'date' => ':Attribute bukan tanggal yang valid.',
    'email' => ':Attribute harus berupa alamat email yang valid.',
    'enum' => ':Attribute yang dipilih tidak valid.',
    'exists' => ':Attribute yang dipilih tidak ditemukan.',
    'integer' => ':Attribute harus berupa angka bulat.',
    'max' => [
        'numeric' => ':Attribute maksimal :max.',
        'string' => ':Attribute maksimal :max karakter.',
    ],
    'min' => [
        'numeric' => ':Attribute minimal :min.',
        'string' => ':Attribute minimal :min karakter.',
    ],
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute sudah digunakan.',

    // Nama field yang ditampilkan di pesan error (ganti "category_id" jadi "kategori")
    'attributes' => [
        'email' => 'email',
        'password' => 'password',
        'name' => 'nama',
        'description' => 'deskripsi',
        'category_id' => 'kategori',
        'code' => 'kode alat',
        'stock' => 'stok',
        'tool_id' => 'alat',
        'quantity' => 'jumlah',
        'borrow_date' => 'tanggal pinjam',
        'due_date' => 'tanggal kembali',
        'purpose' => 'keperluan',
        'admin_note' => 'catatan admin',
        'status' => 'status',
    ],

    // Menerjemahkan nilai khusus di pesan, contoh "after_or_equal:today"
    'values' => [
        'borrow_date' => ['today' => 'hari ini'],
    ],
];
