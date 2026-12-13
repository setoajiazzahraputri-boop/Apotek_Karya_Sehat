<section class="medicine-card pharmacy-profile-card" id="pharmacy-profile" aria-labelledby="pharmacy-profile-heading">
    <div class="pharmacy-profile-heading">
        <h2 id="pharmacy-profile-heading">Pengaturan Informasi Profil Apotek</h2>
        <p>Informasi ini ditampilkan di halaman pelanggan dan struk. Perubahan disimpan ke database apotek.</p>
    </div>

    <form class="pharmacy-profile-form" id="pharmacy-profile-form" method="post" action="{{ route('admin.medicine-profile.profile.update') }}">
        @csrf
        @method('PUT')
        <label class="medicine-field">
            <span>Nama Apotek</span>
            <input name="name" type="text" value="{{ old('name', $profile['name']) }}" required maxlength="120">
        </label>
        <label class="medicine-field">
            <span>Apoteker Penanggung Jawab (APJ)</span>
            <input name="apj" type="text" value="{{ old('apj', $profile['apj']) }}" required maxlength="180">
        </label>
        <label class="medicine-field">
            <span>Jam Operasional</span>
            <input name="hours" type="text" value="{{ old('hours', $profile['hours']) }}" required maxlength="180">
        </label>
        <label class="medicine-field">
            <span>Nomor WhatsApp Farmasi</span>
            <input name="whatsapp" type="tel" value="{{ old('whatsapp', $profile['whatsapp']) }}" required maxlength="32">
        </label>
        <label class="medicine-field medicine-field-wide">
            <span>Alamat Lengkap Apotek</span>
            <input name="address" type="text" value="{{ old('address', $profile['address']) }}" required maxlength="500">
        </label>
        <div class="pharmacy-profile-actions">
            <p class="medicine-feedback profile-feedback" id="profile-feedback" role="status" aria-live="polite" @if (!session('status')) hidden @endif>{{ session('status') }}</p>
            <button class="medicine-primary-button" type="submit">Simpan Perubahan Profil</button>
        </div>
    </form>
</section>
