<div class="modal fade" id="pkConfirmModal" tabindex="-1" aria-labelledby="pkConfirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:14px;">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="pkConfirmTitle">Konfirmasi Tindakan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body py-3">
                <p class="mb-0 text-secondary" id="pkConfirmMessage">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <form id="pkConfirmForm" method="POST" action="">
                    @csrf
                    <input type="hidden" name="_method" id="pkConfirmMethod" value="POST">
                    <button type="submit" id="pkConfirmSubmit" class="btn btn-danger">Ya, Lanjutkan</button>
                </form>
            </div>
        </div>
    </div>
</div>
