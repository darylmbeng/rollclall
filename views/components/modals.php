<!-- views/components/modals.php - Universal Administrative Modals -->

<!-- ══ INSTITUTIONAL RETIREMENT CONFIRMATION MODAL ══ -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px;">
            <div class="modal-header border-0 pb-0 pt-4 px-4 text-center d-block">
                <div class="mb-3">
                    <div class="bg-danger-subtle rounded-circle d-inline-flex align-items-center justify-content-center shadow-sm" style="width: 64px; height: 64px;">
                        <i class="bi bi-trash3-fill text-danger fs-3"></i>
                    </div>
                </div>
                <h4 class="modal-title fw-bold text-navy" id="deleteTitle">Retire Asset?</h4>
                <button type="button" class="btn-close position-absolute end-0 top-0 mt-3 me-3" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <p class="text-secondary mb-0" id="deleteSubtitle">Are you sure you want to formally retire this institutional asset? This action may impact administrative records across the campus.</p>
                <div id="deleteExtraInfo" class="mt-3 small text-danger fw-bold opacity-75"></div>
            </div>
            <div class="modal-footer border-0 p-4 gap-2">
                <button type="button" class="btn btn-light rounded-pill flex-grow-1 py-2 fw-bold" data-bs-dismiss="modal">Cancel Procedure</button>
                <form id="deleteConfirmForm" method="POST" class="flex-grow-1">
                    <input type="hidden" name="action" id="deleteAction">
                    <input type="hidden" name="id" id="deleteId">
                    <button type="submit" class="btn btn-danger rounded-pill w-100 py-2 fw-bold shadow-sm">Authorize Retirement</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const delModal = document.getElementById('deleteConfirmModal');
    if (delModal) {
        delModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const action = button.getAttribute('data-action');
            const id = button.getAttribute('data-id');
            const title = button.getAttribute('data-title') || 'Retire Asset?';
            const subtitle = button.getAttribute('data-subtitle') || 'Are you sure you want to formally retire this institutional asset?';
            const extra = button.getAttribute('data-extra') || '';

            delModal.querySelector('#deleteAction').value = action;
            delModal.querySelector('#deleteId').value = id;
            delModal.querySelector('#deleteTitle').textContent = title;
            delModal.querySelector('#deleteSubtitle').textContent = subtitle;
            delModal.querySelector('#deleteExtraInfo').textContent = extra;
        });
    }
});
</script>
