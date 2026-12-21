@extends('layouts.panel', ['title' => 'Table Categories'])

@section('content')
<header style="margin-bottom: 32px; display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h1 style="font-size: 32px; margin: 0 0 8px;">Table Categories & Pricing</h1>
        <p style="color: var(--slate-600);">Manage table categories, standard booking prices, and member discount rates.</p>
    </div>
    <div>
        <a href="{{ route('admin.table-categories.create') }}" class="btn btn-navy">Create new category</a>
    </div>
</header>

<div class="card-light">
    @if ($categories->isEmpty())
        <p style="color: var(--slate-600); padding: 20px 0; text-align: center;">No table categories defined yet.</p>
    @else
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 14px;">
                <thead>
                    <tr style="border-bottom: 2px solid #E0D5B8; color: var(--slate-600);">
                        <th style="padding: 12px 10px;">Category Name</th>
                        <th style="padding: 12px 10px;">Standard Price</th>
                        <th style="padding: 12px 10px;">Member Discount</th>
                        <th style="padding: 12px 10px;">Associated Tables</th>
                        <th style="padding: 12px 10px;">Status</th>
                        <th style="padding: 12px 10px; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $cat)
                        <tr style="border-bottom: 1px solid #E0D5B8;">
                            <td style="padding: 14px 10px; font-weight: 600;">{{ $cat->name }}</td>
                            <td style="padding: 14px 10px;">£{{ number_format($cat->standard_price / 100, 2) }}</td>
                            <td style="padding: 14px 10px;">
                                {{ $cat->member_discount_value }}{{ $cat->member_discount_type === 'percent' ? '%' : ' flat' }}
                            </td>
                            <td style="padding: 14px 10px;">{{ $cat->tables_count }} tables</td>
                            <td style="padding: 14px 10px;">
                                <span class="badge badge-{{ $cat->active ? 'green' : 'gold' }}">{{ $cat->active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td style="padding: 14px 10px; text-align: right;">
                                <a href="{{ route('admin.table-categories.edit', $cat) }}" class="link-claret" style="margin-right: 12px;">Edit</a>
                                <form method="POST" action="{{ route('admin.table-categories.destroy', $cat) }}" onsubmit="return confirm('Delete this table category?');" style="display: inline;">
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
    @endif
</div>
@endsection
