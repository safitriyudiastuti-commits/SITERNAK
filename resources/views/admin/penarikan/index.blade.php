@extends('layouts.admin')

@section('title', 'Penarikan penjual')

@section('content')
    <div class="page-head">
        <h1>Penarikan penjual</h1>
        <p>Periksa permintaan penarikan dana dari toko dan perbarui statusnya.</p>
    </div>

    <nav class="tabs">
        @foreach (['menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'] as $key => $label)
            <a href="{{ route('admin.penarikan.index', ['status' => $key]) }}" class="tab {{ $status === $key ? 'is-active' : '' }}">{{ $label }} <span class="tab-count">{{ $counts[$key] }}</span></a>
        @endforeach
    </nav>

    <div class="list">
        @forelse ($withdrawals as $withdrawal)
            <article class="list-item" style="display:block;cursor:default">
                <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap">
                    <div class="list-main">
                        <strong>{{ $withdrawal->store?->name ?? 'Toko dihapus' }} · Rp{{ number_format($withdrawal->jumlah, 0, ',', '.') }}</strong>
                        <small>{{ $withdrawal->user?->name ?? 'Peternak' }} · {{ $withdrawal->created_at->format('d-m-Y H:i') }}</small>
                        <small>{{ ucfirst($withdrawal->metode) }} · {{ $withdrawal->nama_bank }} · {{ $withdrawal->nomor_rekening }} · a.n. {{ $withdrawal->atas_nama }}</small>
                    </div>
                    <span class="chip">{{ ucfirst($withdrawal->status) }}</span>
                </div>
                @if (in_array($withdrawal->status, ['menunggu', 'diproses'], true))
                    <form method="POST" action="{{ route('admin.penarikan.update', $withdrawal) }}" style="display:grid;grid-template-columns:minmax(150px,1fr) minmax(220px,2fr) auto;gap:.75rem;align-items:end;margin-top:1rem">
                        @csrf
                        <label style="display:grid;gap:.3rem">Tindakan
                            <select name="status" required>
                                @if ($withdrawal->status === 'menunggu')<option value="diproses">Setujui / proses</option>@else<option value="selesai">Tandai selesai</option>@endif
                                <option value="ditolak">Tolak</option>
                            </select>
                        </label>
                        <label style="display:grid;gap:.3rem">Catatan / alasan
                            <input name="catatan_admin" required maxlength="1000" value="{{ old('catatan_admin') }}" placeholder="Isi catatan atau alasan penolakan">
                        </label>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </form>
                @elseif ($withdrawal->catatan_admin)
                    <small style="display:block;margin-top:.75rem">Catatan admin: {{ $withdrawal->catatan_admin }}</small>
                @endif
            </article>
        @empty
            <div class="empty">Tidak ada penarikan dengan status ini.</div>
        @endforelse
    </div>
    {{ $withdrawals->links() }}
@endsection
