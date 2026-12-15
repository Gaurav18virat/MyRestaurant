<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sheet">
        <form class="modal-content" method="POST" action="">
            @csrf <input type="hidden" name="action" value="reject">
            <div class="modal-header"><h5 class="modal-title">Reject <span class="r-name"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <label class="form-label">Reason (sent to the owner)</label>
                <textarea name="reason" class="form-control" rows="3" required maxlength="500" placeholder="e.g. Address could not be verified"></textarea>
            </div>
            <div class="modal-footer"><button class="btn btn-danger w-100">Reject registration</button></div>
        </form>
    </div>
</div>
@push('scripts')
<script>
$('#rejectModal').on('show.bs.modal', function (e) {
    const $b = $(e.relatedTarget);
    $(this).find('form').attr('action', $b.data('action'));
    $(this).find('.r-name').text($b.data('name'));
});
</script>
@endpush
