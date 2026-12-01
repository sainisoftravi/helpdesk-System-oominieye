@extends('themes.default1.admin.layout.admin')

@section('Tickets')
class="nav-link active"
@stop

@section('ticket-menu-parent')
class="nav-item menu-open"
@stop

@section('ticket-menu-open')
class="nav nav-treeview menu-open"
@stop

@section('status')
class="nav-link active"
@stop

@section('PageHeader')
<h3>{!! Lang::get('lang.settings') !!}</h3>
@stop

@section('breadcrumbs')
<ol class="breadcrumb">
</ol>
@stop

@section('content')
@if(Session::has('errors'))
<div class="alert alert-danger alert-dismissible">
    <i class="fa-solid fa-ban"></i>
    <b>{!! Lang::get('lang.alert') !!} !</b>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    @foreach ($errors->all() as $error)
    <li class="error-message-padding">{{ $error }}</li>
    @endforeach
</div>
@endif
@if(Session::has('success'))
<div class="alert alert-success alert-dismissible">
    <i class="fa-solid fa-circle-check"></i>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    {{Session::get('success')}}
</div>
@endif
@if(Session::has('failed'))
<div class="alert alert-danger alert-dismissible">
    <i class="fa-solid fa-ban"></i>
    <b>{!! Lang::get('lang.alert') !!} !</b>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    <p>{{Session::get('failed')}}</p>
</div>
@endif
@if(Session::has('fails'))
<div class="alert alert-danger alert-dismissible">
    <i class="fa-solid fa-ban"></i>
    <b>{!! Lang::get('lang.alert') !!} !</b>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    <p>{{Session::get('fails')}}</p>
</div>
@endif

<div class="card card-light mb-3">
    <div class="card-header">
        <h3 class="card-title">Create New Status</h3>
    </div>
    <div class="card-body">
        {!! html()->form('POST', route('statuss.create'))->open() !!}
        <div class="row">
            <div class="col-md-3">
                <div class="mb-3">
                    <label>{!! Lang::get('lang.name') !!} <span class="text-red">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. In Progress" required>
                </div>
            </div>
            <div class="col-md-2">
                <div class="mb-3">
                    <label>{!! Lang::get('lang.display_order') !!} <span class="text-red">*</span></label>
                    <input type="number" name="sort" min="1" class="form-control" value="{{ ($statuss->max('sort') ?? 7) + 1 }}" required>
                </div>
            </div>
            <div class="col-md-3">
                <div class="mb-3">
                    <label>{!! Lang::get('lang.icon_class') !!} <span class="text-red">*</span></label>
                    <select name="icon_class" class="form-control" required>
                        <option value="fa-solid fa-spinner">Spinner (In Progress)</option>
                        <option value="fa-solid fa-clock">Clock (Pending / Waiting)</option>
                        <option value="fa-solid fa-folder-open">Folder Open</option>
                        <option value="fa-solid fa-circle-check">Check Circle (Resolved)</option>
                        <option value="fa-solid fa-pen-to-square">Edit / Working</option>
                        <option value="fa-solid fa-bars">Bars</option>
                        <option value="fa-solid fa-bell">Bell</option>
                        <option value="fa-solid fa-bookmark">Bookmark</option>
                        <option value="fa-solid fa-bug">Bug</option>
                        <option value="fa-solid fa-triangle-exclamation">Warning</option>
                    </select>
                </div>
            </div>
            <div class="col-md-2">
                <div class="mb-3">
                    <label>State</label>
                    <select name="state" class="form-control">
                        <option value="open" selected>Open (Active)</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <div class="mb-3 w-100">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="email_user" value="1" id="create_email_user">
                        <label class="form-check-label" for="create_email_user">Email user</label>
                    </div>
                    <button type="submit" class="btn btn-success w-100">Create Status</button>
                </div>
            </div>
        </div>
        {!! html()->form()->close() !!}
    </div>
</div>

<div class="card card-light">
    <div class="card-header">
        <h3 class="card-title">{!! Lang::get('lang.list_of_status') !!}</h3>
    </div><!-- /.box-header -->
    <div class="card-body">
        <table id="example1" class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>{!! Lang::get('lang.name') !!}</th>
                    <th>State</th>
                    <th>{!! Lang::get('lang.display_order') !!}</th>
                    <th>{!! Lang::get('lang.action') !!}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($statuss as $status)
                <?php if ($status->name == 'Deleted') continue; ?>
                <tr>
                    <td><i class="{!! $status->icon_class !!} me-1"></i> {!! $status->name !!}</td>
                    <td>{!! ucfirst($status->state ?? 'open') !!}</td>
                    <td>{!! $status->sort !!}</td>
                    <td>
                        <a href="{!! route('status.edit',$status->id) !!}" class="btn btn-primary btn-sm">{!! Lang::get('lang.edit_details') !!}</a>
                        @if($status->id > 5)
                        <a href="{!! route('statuss.delete', $status->id) !!}" class="btn btn-danger btn-sm" onclick="return confirm('Delete this status?')">Delete</a>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div><!-- /.box-body -->
</div>
@stop
