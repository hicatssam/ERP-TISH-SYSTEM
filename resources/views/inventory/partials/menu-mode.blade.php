<form method="POST" action="{{ route('inventory.menu.update', $row['id']) }}" data-confirm-bypass="1">
    @csrf @method('PATCH')
    <button class="btn btn-sm {{ $look }}" name="mode" value="{{ $mode }}">{{ $label }}</button>
</form>
