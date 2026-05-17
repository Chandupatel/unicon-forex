@extends('layouts.app')

@section('title', 'Manage Skin Tones')
@section('page-title', 'Manage Skin Tones')

@section('content')
<!-- Skin Tones Grid -->
<div class="row g-4" id="skinToneContainer">
    @foreach($skinTones as $skinTone)
        <div class="col-xl-3 col-md-4 col-sm-6">
            <div class="card shadow-sm border-0">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <div style="width:40px;height:40px;background:{{ $skinTone->color_code }};border-radius:50%;margin-right:12px;"></div>
                        <div>
                            <h6 class="mb-0">{{ $skinTone->name }}</h6>
                            <small class="text-muted">{{ $skinTone->color_code }}</small>
                        </div>
                    </div>

                    <div class="dropdown">
                        <button class="btn btn-sm btn-light dropdown-toggle-no-caret" type="button" id="dropdown{{ $skinTone->id }}" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="dropdown{{ $skinTone->id }}">
                            <li>
                                <button type="button" class="dropdown-item" onclick="openEditModal({{ $skinTone->id }}, {{ json_encode($skinTone->name) }}, {{ json_encode($skinTone->color_code) }}, {{ json_encode($skinTone->title) }}, {{ json_encode($skinTone->subtitle) }}, {{ json_encode($skinTone->description) }})">
                                    <i class="bi bi-pencil"></i> Edit
                                </button>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item text-danger" onclick="deleteSkinTone({{ $skinTone->id }})">
                                    <i class="bi bi-trash"></i> Delete
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<!-- Add Skin Tone Button -->
<div class="mt-3">
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#skinToneModal" onclick="openAddModal()">
        <i class="bi bi-plus-circle"></i> Add Skin Tone
    </button>
</div>

<!-- Pagination -->
<div class="mt-4">
    {{ $skinTones->links() }}
</div>

<!-- Skin Tone Modal -->
<div class="modal fade" id="skinToneModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="skinToneForm" method="POST">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add Skin Tone</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Skin Tone Name</label>
                        <input type="text" name="name" id="toneName" class="form-control" placeholder="e.g. Fair" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Color Code</label>
                        <input type="color" name="color_code" id="toneColor" class="form-control form-control-color" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" id="toneTitle" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Subtitle</label>
                        <input type="text" name="subtitle" id="toneSubtitle" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="toneDescription" class="form-control" rows="3"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Form -->
<form id="deleteForm" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>
@endsection

@push('scripts')
<script>
function openAddModal() {
    document.getElementById("modalTitle").innerText = "Add Skin Tone";
    document.getElementById("skinToneForm").action = "{{ route('skin-tones.store') }}";
    document.getElementById("formMethod").value = "POST";
    document.getElementById("toneName").value = "";
    document.getElementById("toneColor").value = "#000000";
    document.getElementById("toneTitle").value = "";
    document.getElementById("toneSubtitle").value = "";
    document.getElementById("toneDescription").value = "";
}

function openEditModal(id, name, color, title, subtitle, description) {
    document.getElementById("modalTitle").innerText = "Edit Skin Tone";
    document.getElementById("skinToneForm").action = "/skin-tones/" + id;
    document.getElementById("formMethod").value = "PUT";
    document.getElementById("toneName").value = name || "";
    document.getElementById("toneColor").value = color || "#000000";
    document.getElementById("toneTitle").value = title || "";
    document.getElementById("toneSubtitle").value = subtitle || "";
    document.getElementById("toneDescription").value = description || "";

    var myModal = new bootstrap.Modal(document.getElementById('skinToneModal'));
    myModal.show();
}

function deleteSkinTone(id) {
    if (confirm("Are you sure you want to delete this skin tone?")) {
        const form = document.getElementById('deleteForm');
        form.action = "/skin-tones/" + id;
        form.submit();
    }
}
</script>
@endpush
