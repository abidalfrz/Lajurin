<?php

return [
    'required' => ':attribute wajib diisi.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'string' => ':attribute harus berupa teks.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'boolean' => ':attribute harus berupa pilihan yang valid.',
    'in' => 'Pilihan :attribute tidak valid.',
    'exists' => ':attribute yang dipilih tidak ditemukan.',
    'unique' => ':attribute sudah digunakan.',
    'uuid' => ':attribute harus berupa UUID yang valid.',
    'prohibited' => ':attribute tidak boleh dikirim.',
    'date_format' => ':attribute harus memakai format :format.',
    'after_or_equal' => ':attribute harus sama dengan atau setelah :date.',
    'image' => ':attribute harus berupa gambar.',
    'mimes' => ':attribute harus berupa berkas bertipe :values.',
    'uploaded' => ':attribute gagal diunggah.',
    'max' => ['string' => ':attribute maksimal :max karakter.', 'numeric' => ':attribute maksimal :max.', 'file' => ':attribute maksimal :max KB.'],
    'min' => ['string' => ':attribute minimal :min karakter.', 'numeric' => ':attribute minimal :min.'],
    'attributes' => [
        'name' => 'nama', 'password' => 'kata sandi', 'quantity' => 'jumlah', 'item_id' => 'barang',
        'category_id' => 'kategori', 'unit' => 'satuan', 'minimum_stock' => 'stok minimum',
        'type' => 'jenis mutasi', 'counterparty' => 'sumber atau penerima', 'reference' => 'referensi',
        'reason' => 'alasan', 'is_active' => 'status aktif', 'role' => 'peran', 'locale' => 'bahasa',
        'from' => 'tanggal awal', 'to' => 'tanggal akhir', 'physical_stock' => 'hitungan fisik',
        'photo' => 'foto barang',
    ],
];
