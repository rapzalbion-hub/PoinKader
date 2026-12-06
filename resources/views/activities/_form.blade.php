<div class="row g-3">
    <div class="col-md-8">
        <label for="title" class="form-label">Nama Kegiatan <span class="text-danger">*</span></label>
        <input type="text" id="title" name="title" value="{{ old('title', $activity->title ?? '') }}" class="form-control @error('title') is-invalid @enderror" required>
        @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="category_id" class="form-label">Kategori Kegiatan <span class="text-danger">*</span></label>
        <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
            <option value="">-- Pilih Kategori --</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected((string) old('category_id', $activity->category_id ?? '') === (string) $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
        @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="activity_date" class="form-label">Tanggal Kegiatan <span class="text-danger">*</span></label>
        <input type="date" id="activity_date" name="activity_date" value="{{ old('activity_date', isset($activity) ? $activity->activity_date->format('Y-m-d') : now()->format('Y-m-d')) }}" class="form-control @error('activity_date') is-invalid @enderror" required>
        @error('activity_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-6 col-md-4">
        <label for="start_time" class="form-label">Waktu Mulai <span class="text-danger">*</span></label>
        <input type="time" id="start_time" name="start_time" value="{{ old('start_time', isset($activity) ? substr($activity->start_time, 0, 5) : '08:00') }}" class="form-control @error('start_time') is-invalid @enderror" required>
        @error('start_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-6 col-md-4">
        <label for="end_time" class="form-label">Waktu Selesai <span class="text-danger">*</span></label>
        <input type="time" id="end_time" name="end_time" value="{{ old('end_time', isset($activity) ? substr($activity->end_time, 0, 5) : '11:00') }}" class="form-control @error('end_time') is-invalid @enderror" required>
        @error('end_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="location" class="form-label">Lokasi <span class="text-danger">*</span></label>
        <input type="text" id="location" name="location" value="{{ old('location', $activity->location ?? '') }}" class="form-control @error('location') is-invalid @enderror" placeholder="Contoh: Balai Desa Nglarangan" required>
        @error('location') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="organizer" class="form-label">Penyelenggara <span class="text-danger">*</span></label>
        <input type="text" id="organizer" name="organizer" value="{{ old('organizer', $activity->organizer ?? 'PR IPNU & IPPNU Desa Nglarangan') }}" class="form-control @error('organizer') is-invalid @enderror" required>
        @error('organizer') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="target_organization" class="form-label">Target Peserta <span class="text-danger">*</span></label>
        <select id="target_organization" name="target_organization" class="form-select @error('target_organization') is-invalid @enderror" required>
            @foreach(\App\Enums\TargetOrganization::cases() as $target)
                <option value="{{ $target->value }}" @selected(old('target_organization', $activity->target_organization->value ?? 'GABUNGAN') === $target->value)>
                    {{ $target->label() }}
                </option>
            @endforeach
        </select>
        @error('target_organization') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="status" class="form-label">Status Kegiatan <span class="text-danger">*</span></label>
        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
            @foreach(\App\Enums\ActivityStatus::cases() as $st)
                <option value="{{ $st->value }}" @selected(old('status', $activity->status->value ?? 'published') === $st->value)>
                    {{ $st->label() }}
                </option>
            @endforeach
        </select>
        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="capacity" class="form-label">Kapasitas Peserta (Opsional)</label>
        <input type="number" id="capacity" name="capacity" min="1" value="{{ old('capacity', $activity->capacity ?? '') }}" class="form-control @error('capacity') is-invalid @enderror" placeholder="Kosongkan jika tidak dibatasi">
        @error('capacity') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="point_rule_id" class="form-label">Aturan Poin Peserta</label>
        <select id="point_rule_id" name="point_rule_id" class="form-select @error('point_rule_id') is-invalid @enderror">
            <option value="">Otomatis sesuai kategori</option>
            @foreach($pointRules as $rule)
                <option value="{{ $rule->id }}" @selected((string) old('point_rule_id', $activity->point_rule_id ?? '') === (string) $rule->id)>
                    {{ $rule->name }} (+{{ $rule->points }} poin)
                </option>
            @endforeach
        </select>
        @error('point_rule_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    @if($routePrefix === 'admin' && $periods->isNotEmpty())
        <div class="col-md-6">
            <label for="period_id" class="form-label">Periode Kepengurusan</label>
            <select id="period_id" name="period_id" class="form-select">
                @foreach($periods as $period)
                    <option value="{{ $period->id }}" @selected((string) old('period_id', $activity->period_id ?? $periods->firstWhere('is_active', true)?->id) === (string) $period->id)>
                        {{ $period->name }} {{ $period->is_active ? '(Aktif)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="col-12">
        <label for="description" class="form-label">Deskripsi Kegiatan</label>
        <textarea id="description" name="description" rows="4" class="form-control @error('description') is-invalid @enderror" placeholder="Jelaskan tujuan, agenda, dan perlengkapan yang perlu dibawa kader...">{{ old('description', $activity->description ?? '') }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="poster" class="form-label">Poster Kegiatan (JPG/PNG/WebP, maks 2 MB)</label>
        <input type="file" id="poster" name="poster" accept="image/jpeg,image/png,image/webp" class="form-control @error('poster') is-invalid @enderror">
        @error('poster') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
