@extends('layouts.panel', ['title' => 'Dining Tables'])

@section('content')
<header style="margin-bottom: 32px; display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h1 style="font-size: 32px; margin: 0 0 8px;">Dining Tables</h1>
        <p style="color: var(--slate-600);">Manage dining tables, assign them to halls, and set capacities.</p>
    </div>
    <div>
        <a href="{{ route('admin.dining-tables.create') }}" class="btn btn-navy">Create new table</a>
    </div>
</header>

<div class="card-light">
    @if ($tables->isEmpty())
        <p style="color: var(--slate-600); padding: 20px 0; text-align: center;">No dining tables created yet.</p>
    @else
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 14px;">
                <thead>
                    <tr style="border-bottom: 2px solid #E0D5B8; color: var(--slate-600);">
                        <th style="padding: 12px 10px;">Number</th>
                        <th style="padding: 12px 10px;">Hall</th>
                        <th style="padding: 12px 10px;">Category</th>
                        <th style="padding: 12px 10px;">Capacity</th>
                        <th style="padding: 12px 10px;">Status</th>
                        <th style="padding: 12px 10px; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tables as $table)
                        <tr style="border-bottom: 1px solid #E0D5B8;">
                            <td style="padding: 14px 10px; font-weight: 600;">
                                <div style="display: flex; gap: 10px; align-items: center;">
                                    @if ($table->heroImage())
                                        <img src="{{ route('media.public', $table->heroImage()->path) }}" alt="{{ $table->heroImage()->alt_text ?: 'Table '.$table->number }}" style="width: 56px; height: 42px; object-fit: cover; border-radius: 4px;">
                                    @endif
                                    <span>{{ $table->number }}</span>
                                </div>
                            </td>
                            <td style="padding: 14px 10px;">{{ $table->hall?->name ?? 'None' }}</td>
                            <td style="padding: 14px 10px;">{{ $table->category?->name ?? 'Standard' }}</td>
                            <td style="padding: 14px 10px;">{{ $table->capacity }} guests</td>
                            <td style="padding: 14px 10px;">
                                <span class="badge badge-{{ $table->active ? 'green' : 'gold' }}">{{ $table->active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td style="padding: 14px 10px; text-align: right;">
                                <a href="{{ route('admin.dining-tables.edit', $table) }}" class="link-claret" style="margin-right: 12px;">Edit</a>
                                <form method="POST" action="{{ route('admin.dining-tables.destroy', $table) }}" onsubmit="return confirm('Delete this table?');" style="display: inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="link-claret" style="background: none; border: none; cursor: pointer; font: inherit; color: #c5221f;">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="margin-top: 20px;">
            {{ $tables->links() }}
        </div>
    @endif
</div>
@endsection
