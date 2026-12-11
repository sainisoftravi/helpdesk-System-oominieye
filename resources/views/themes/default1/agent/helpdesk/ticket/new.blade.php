@extends('themes.default1.agent.layout.agent')

@section('Tickets')
class="nav-link active"
@stop

@section('ticket-bar')
active
@stop

@section('newticket')
class="nav-link active"
@stop

@section('ticket')
class="active"
@stop
<style>
    .clear-input {
        position: absolute;
        top: 20%;
        right: 5%;
        bottom: 0;
        width: 30px;
        margin: auto;
    }
</style>
@section('PageHeader')
<h3>{{Lang::get('lang.tickets')}}</h3>
@stop

@section('content')

<!-- Main content -->
{!! html()->form('POST', route('post.newticket'))->attributes(['id' => 'form'])->open() !!}
@if(Session::has('success'))
<div class="alert alert-success alert-dismissible">
    <i class="fa-solid fa-circle-check"></i>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    {{Session::get('success')}}
</div>
@endif
<!-- failure message -->
@if(Session::has('fails'))
<div class="alert alert-danger alert-dismissible">
    <i class="fa-solid fa-ban"></i>
    <b>{!! Lang::get('lang.alert') !!}!</b>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    {{Session::get('fails')}}
</div>
@endif
@if(Session::has('errors'))
<div class="alert alert-danger alert-dismissible">
    <i class="fa-solid fa-ban"></i>
    <b>{!! Lang::get('lang.alert') !!}!</b>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    <br/>
    @if($errors->first('email'))
    <li class="error-message-padding">{!! $errors->first('email', ':message') !!}</li>
    @endif
    @if($errors->first('first_name'))
    <li class="error-message-padding">{!! $errors->first('first_name', ':message') !!}</li>
    @endif
    @if($errors->first('phone'))
    <li class="error-message-padding">{!! $errors->first('phone', ':message') !!}</li>
    @endif
    @if($errors->first('subject'))
    <li class="error-message-padding">{!! $errors->first('subject', ':message') !!}</li>
    @endif
    @if($errors->first('body'))
    <li class="error-message-padding">{!! $errors->first('body', ':message') !!}</li>
    @endif
    @if($errors->first('code'))
    <li class="error-message-padding">{!! $errors->first('code', ':message') !!}</li>
    @endif
    @if($errors->first('mobile'))
    <li class="error-message-padding">{!! $errors->first('mobile', ':message') !!}</li>
    @endif
</div>
@endif

<div class="card card-light">
    
    <div class="card-header" id='box-header1'>
        <h3 class="card-title">{!! Lang::get('lang.create_ticket') !!}</h3>
    </div><!-- /.box-header -->
    
    <div class="card-body">
        
        <div class="card card-light">
            
            <div class="card-header">
                <h3 class="card-title">{!! Lang::get('lang.user_details') !!}:</h3>
            </div>

            <div class="card-body">

                <div class="mb-3">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="user_search"><i class="fa-solid fa-magnifying-glass"></i> Search Existing User (Name / Email / Mobile)</label>
                            <input type="text" id="user_search" class="form-control" placeholder="Type customer name, first name, email, or mobile..." autocomplete="off">
                        </div>
                        <div class="col-md-6 d-flex align-items-end gap-2">
                            <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#quickAddUserModal">
                                <i class="fa-solid fa-user-plus"></i> Add New User
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="clear_user_selection">
                                <i class="fa-solid fa-eraser"></i> Clear
                            </button>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <!-- email -->
                            <div class="mb-3 {{ $errors->has('email') ? 'has-error' : '' }}">
                                {!! html()->label(Lang::get('lang.email'), 'email') !!}
                                @if ($email_mandatory->status == 1)
                                <span class="text-red"> *</span>
                                @endif

                                {!! html()->text('email', null)->class('form-control')->id('email') !!}
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <!-- email -->
                            <div class="mb-3 {{ $errors->has('first_name') ? 'has-error' : '' }}">
                                {!! html()->label(Lang::get('lang.first_name'), 'email') !!} <span class="text-red"> *</span>
                               <!--  {!! html()->text('email', null)->class('form-control') !!} -->
                               <input type="text" name="first_name" id="first_name" class="form-control" value="{{ old('first_name') }}">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <!-- full name -->
                            <div class="mb-3 {{ $errors->has('last_name') ? 'has-error' : '' }}">
                                {!! html()->label(Lang::get('lang.last_name'), 'fullname') !!} <span class="text-red"></span>
                                <input type="text" name="last_name" id="last_name" class="form-control" value="{{ old('last_name') }}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-1 mb-3 {{ Session::has('country_code_error') ? 'has-error' : '' }}">
                            <div class="mb-3 {{ $errors->has('code') ? 'has-error' : '' }}">
                            {!! html()->label(Lang::get('lang.country-code'), 'code') !!}
                            @if ($email_mandatory->status == 0 || $settings->status == 1)
                                 <span class="text-red"> *</span>
                            @endif

                            {!! html()->text('code', old('code', $phonecode ?: '91'))->class('form-control')->id('country_code')->placeholder($phonecode ?: '91')->attributes(['title' => Lang::get('lang.enter-country-phone-code')]) !!}
                            </div>
                        </div>
                        <div class="col-md-5">
                            <!-- phone -->
                            <div class="mb-3 {{ $errors->has('mobile') ? 'has-error' : '' }}">
                                <label>{!! Lang::get('lang.mobile_number') !!}:</label>
                                @if ($email_mandatory->status == 0 || $settings->status == 1)
                                 <span class="text-red"> *</span>
                                @endif
                                {!! html()->input('tel', 'mobile', null)->class('form-control')->attributes(['inputmode' => 'numeric', 'pattern' => '[0-9]*'])->id('mobile') !!}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <!-- phone -->
                            <div class="mb-3 {{ $errors->has('phone') ? 'has-error' : '' }}">
                                <label>{!! Lang::get('lang.phone') !!}:</label>
                                {!! html()->input('tel', 'phone', null)->class('form-control')->attributes(['inputmode' => 'numeric', 'pattern' => '[0-9]*'])->id('phone_number') !!}
                                {!! $errors->first('phone', '<spam class="help-block text-red">:message</spam>') !!}
                            </div>
                        </div>
                        <!--  <div class="mb-3">
                             <div class="col-md-2">
                                 <label>Ticket Notice:</label>
                             </div>
                             <div class="col-md-6">
                                 <input type="checkbox" name="notice" id=""> Send alert to User
                             </div>
                         </div> -->
                    </div>
                </div>
            </div>
        </div>
    

        <div class="card card-light">
            
            <div class="card-header">

                <h3 class="card-title">{!! Lang::get('lang.ticket_option') !!}:</h3>
            </div>

            <div class="card-body">
                <!-- ticket options -->
                <div class="mb-3">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label>{!! Lang::get('lang.help_topic') !!}:</label>
                                <?php $helptopicsList = App\Model\helpdesk\Manage\Help_topic::where('status', '=', 1)->select('topic', 'id', 'department')->get(); ?>
                                <select name="helptopic" id="selectid" class="form-control select">
                                    @foreach($helptopicsList as $ht)
                                    <option value="{{ $ht->id }}" data-dept="{{ $ht->department }}">{{ $ht->topic }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <!-- sla plan -->
                            <div class="mb-3">
                                <label>{!! Lang::get('lang.sla_plan') !!}:</label>
                                <?php $sla_plan = App\Model\helpdesk\Manage\Sla_plan::where('status', '=', 1)->select('grace_period', 'id')->get(); ?>
                                {!! html()->select('sla', ['SLA'=>$sla_plan->pluck('grace_period','id')->toArray()], null)->class('form-control select') !!}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <!-- due date -->
                            <div class="mb-3" id="duedate">
                                <label>{!! Lang::get('lang.due_date') !!}:</label>
                                {!! html()->text('duedate', null)->class('form-control')->id('datemask') !!}
                                <button class="btn  clear-input" id="duedates" style="display: none" type="button"><i class="fa-solid fa-xmark"></i></button>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <!-- assign to -->
                            <div class="mb-3">
                                <label>{!! Lang::get('lang.assign_to') !!}:</label>
                                <?php
                                    $agents = App\User::where('role', '!=', 'user')->where('active', '=', 1)->orderBy('first_name')->get();
                                    $departments = App\Model\helpdesk\Agent\Department::orderBy('name')->get();
                                    $deptNamesMap = $departments->pluck('name', 'id');
                                ?>
                                <select name="assignto" id="newticket_assignto" class="form-control select">
                                    <option value="">Select an Agent (or Auto by Country)</option>
                                    @foreach($agents as $ag)
                                    <option value="{{ $ag->id }}" data-dept="{{ $ag->primary_dpt }}">
                                        {{ trim($ag->first_name . ' ' . $ag->last_name) ?: $ag->user_name }}{{ $ag->primary_dpt && isset($deptNamesMap[$ag->primary_dpt]) ? ' (' . $deptNamesMap[$ag->primary_dpt] . ')' : '' }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label>Department:</label>
                                <select name="dept_id" id="newticket_dept_id" class="form-control">
                                    <option value="">-- Default (From Help Topic) --</option>
                                    @foreach($departments as $dpt)
                                    <option value="{{ $dpt->id }}">{{ $dpt->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label>Ticket Source:</label>
                                <?php $sources = App\Model\helpdesk\Ticket\Ticket_source::orderBy('id')->get(); ?>
                                <select name="ticket_source" class="form-control">
                                    @foreach($sources as $src)
                                    <option value="{{ $src->id }}" {{ strtolower($src->name) === 'agent' ? 'selected' : '' }}>{{ $src->value }}</option>
                                    @endforeach
                                    @if(!$sources->contains(fn($s) => strtolower($s->name) === 'phone'))
                                    <option value="phone">Phone Call</option>
                                    @endif
                                    @if(!$sources->contains(fn($s) => strtolower($s->name) === 'whatsapp'))
                                    <option value="whatsapp">WhatsApp</option>
                                    @endif
                                </select>
                            </div>
                        </div>
                        <div id="response" class="col-md-6 mb-3"></div>
                    </div>
                    <div class="row">
                    {{-- Event fire --}}
                    <?php \Illuminate\Support\Facades\Event::dispatch(new App\Events\ClientTicketForm()); ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-light">
            
            <div class="card-header">
                <h3 class="card-title">{!! Lang::get('lang.ticket_detail') !!}:</h3>
            </div>

            <div class="card-body">
                <!-- ticket details -->
                <div class="mb-3">
                    <!-- subject -->
                    <div class="mb-3 {{ $errors->has('subject') ? 'has-error' : '' }}">
                        <div class="row">
                            <div class="col-md-1">
                                <label>{!! Lang::get('lang.subject') !!}:<span class="text-red"> *</span></label>
                            </div>
                            <div class="col-md-11">
                                {!! html()->text('subject', null)->class('form-control') !!}
                            </div>
                        </div>
                    </div>
                    <div class="mb-3 {{ $errors->has('body') ? 'has-error' : '' }}">
                        <!-- details -->
                        <div class="row">
                            <div class="col-md-1">
                                <label>{!! Lang::get('lang.detail') !!}:<span class="text-red"> *</span></label>
                            </div>
                            <div class="col-md-11">
                                {!! html()->textarea('body', null)->class('form-control')->id('body')->attributes(['style' => "width:100%; height:150px;"]) !!}

                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <!-- priority -->
                        <div class="row">
                            <div class="col-md-1">
                                <label>{!! Lang::get('lang.priority') !!}:</label>
                            </div>
                            <div class="col-md-5">
                                <?php $Priority = App\Model\helpdesk\Ticket\Ticket_Priority::where('status','=',1)->get(); ?>
                                {!! html()->select('priority', [Lang::get('lang.priorities')=>$Priority->pluck('priority','priority_id')->toArray()], null)->class('form-control select') !!}
                            </div>
                            
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card-footer">
        <div class="row">
            <div class="col-md-3">
                <input type="submit" value="{!! Lang::get('lang.create_ticket') !!}" class="btn btn-primary">
            </div>
        </div>
    </div>
</div><!-- /. box -->
{!! html()->closeModelForm() !!}
<script type="text/javascript">
    $(document).ready(function () {
        var helpTopic = $("#selectid").val();
        send(helpTopic);
        $("#selectid").on("change", function () {
            helpTopic = $("#selectid").val();
            send(helpTopic);
        });
        function send(helpTopic) {
            $.ajax({
                url: "{{url('/get-helptopic-form')}}",
                data: {'helptopic': helpTopic},
                type: "GET",
                dataType: "html",
                success: function (response) {
                    $("#response").html(response);
                },
                error: function (response) {
                    $("#response").html(response);
                }
            });
        }
    });
    $(function () {
        $("textarea").summernote({
            height: 300,
            tabsize: 2,
            toolbar: [
            ['style', ['bold', 'italic', 'underline', 'clear']],
            ['font', ['strikethrough', 'superscript', 'subscript']],
            ['fontsize', ['fontsize']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['height', ['height']]
          ]
          });
    });

    $(document).ready(function () {
        $('#form').submit(function () {
            var duedate = document.getElementById('datemask').value;
            if (duedate) {
                var pattern = /^([0-9]{2})\/([0-9]{2})\/([0-9]{4})$/;
                if (pattern.test(duedate) === true) {
                    $('#duedate').removeClass("has-error");
                    $('#clear-up').remove();
                } else {
                    $('#duedate').addClass("has-error");
                    $('#clear-up').remove();
                    $('#box-header1').append("<div id='clear-up'><br><br><div class='alert alert-danger alert-dismissible'><i class='fa-solid fa-ban'></i><button type='button' class='btn-close' data-bs-dismiss='alert' aria-hidden='true'></button> Invalid Due date</div></div>");
                    return false;
                }
            }
        });
    });
                var existingUserEmail = null;
                $(document).ready(function(){
                    // Editing the email away from the selected user means a different user: unlock the fields.
                    $('#email').on('input', function () {
                        if (existingUserEmail !== null && $(this).val() !== existingUserEmail) {
                            existingUserEmail = null;
                            // Clear too, so the previous user's name/mobile isn't carried onto a new user.
                            $('#first_name, #last_name, #country_code, #phone_number, #mobile').val('').prop('readonly', false).removeClass('bg-light');
                        }
                    });
                    var applySelectedUser = function (f, item) {
                        var fill = function (name, value) {
                            if (value && f[name]) {
                                f[name].value = value;
                                $(f[name]).prop('readonly', true).addClass('bg-light');
                            }
                        };
                        $('#first_name, #last_name, #country_code, #phone_number, #mobile').val('').prop('readonly', false).removeClass('bg-light');
                        if (item.email && f['email']) {
                            f['email'].value = item.email;
                        }
                        fill('first_name', item.first_name);
                        fill('last_name', item.last_name);
                        fill('country_code', item.country_code || @json($phonecode ?: '91'));
                        fill('phone_number', item.phone_number);
                        fill('mobile', item.mobile);
                        existingUserEmail = item.email;

                        if (item.country) {
                            window.selectedUserCountry = item.country;
                            selectCountryInCustomForm(item.country);
                        }
                    };

                    function selectCountryInCustomForm(countryName) {
                        if (!countryName) return;
                        var targetCountry = String(countryName).trim().toLowerCase();
                        var aliases = {
                            'united arab emirates': 'uae',
                            'saudi arabia': 'saudi'
                        };
                        var normalizedTarget = aliases[targetCountry] || targetCountry;
                        $('#response select').each(function () {
                            var selName = String($(this).attr('name') || '').toLowerCase();
                            if (selName.indexOf('country') !== -1) {
                                var $sel = $(this);
                                $sel.find('option').each(function () {
                                    var optVal = String($(this).val() || '').trim().toLowerCase();
                                    var optTxt = String($(this).text() || '').trim().toLowerCase();
                                    var normVal = aliases[optVal] || optVal;
                                    var normTxt = aliases[optTxt] || optTxt;
                                    if (normVal === normalizedTarget || normTxt === normalizedTarget) {
                                        $sel.val($(this).val()).trigger('change');
                                        return false;
                                    }
                                });
                            }
                        });
                    }

                    function filterNewTicketAgentsByDept() {
                        var deptId = String($('#newticket_dept_id').val() || '');
                        if (!deptId) {
                            deptId = String($('#selectid option:selected').data('dept') || '');
                        }
                        var $assignto = $('#newticket_assignto');
                        $assignto.find('option').each(function () {
                            if (!$(this).val()) return;
                            var optDept = String($(this).data('dept') || '');
                            var match = !deptId || optDept === deptId;
                            $(this).prop('disabled', !match).toggle(match);
                        });
                        if ($assignto.find('option:selected').prop('disabled')) {
                            $assignto.val('');
                        }
                    }

                    $('#newticket_dept_id').on('change', filterNewTicketAgentsByDept);
                    $('#selectid').on('change', function () {
                        var topicDept = String($(this).find('option:selected').data('dept') || '');
                        if (topicDept) {
                            $('#newticket_dept_id').val(topicDept);
                        }
                        filterNewTicketAgentsByDept();
                    });
                    filterNewTicketAgentsByDept();

                    $('#clear_user_selection').on('click', function () {
                        existingUserEmail = null;
                        window.selectedUserCountry = null;
                        $('#user_search, #email, #first_name, #last_name, #phone_number, #mobile').val('').prop('readonly', false).removeClass('bg-light');
                    });

                    $('#quickAddUserForm').on('submit', function (e) {
                        e.preventDefault();
                        $('#quickUserAlert').empty();
                        $('#quickUserSubmitBtn').prop('disabled', true);
                        $.ajax({
                            type: 'POST',
                            url: "{{ route('user.quick-store') }}",
                            data: $(this).serialize(),
                            success: function (res) {
                                $('#quickUserSubmitBtn').prop('disabled', false);
                                if (res && res.user) {
                                    var formEl = document.getElementById('form');
                                    applySelectedUser(formEl, res.user);
                                    $('#user_search').val((res.user.first_name + ' ' + (res.user.last_name || '')).trim());
                                    $('#quickAddUserModal').modal('hide');
                                    $('#quickAddUserForm')[0].reset();
                                }
                            },
                            error: function (xhr) {
                                $('#quickUserSubmitBtn').prop('disabled', false);
                                var msg = 'Unable to create user.';
                                if (xhr.responseJSON && xhr.responseJSON.errors) {
                                    msg = Object.values(xhr.responseJSON.errors).map(function (v) { return v[0]; }).join('<br>');
                                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                                    msg = xhr.responseJSON.message;
                                }
                                $('#quickUserAlert').html('<div class="alert alert-danger py-2">' + msg + '</div>');
                            }
                        });
                    });

                    $("#user_search, #email, #first_name").autocomplete({
                        source: "{!!URL::route('post.newticket.autofill')!!}",
                        minLength: 1,
                        select: function (evt, ui) {
                            evt.preventDefault();
                            applySelectedUser(this.form, ui.item);
                            if (this.id === 'user_search') {
                                $(this).val(ui.item.first_name ? (ui.item.first_name + ' ' + (ui.item.last_name || '')).trim() : ui.item.email);
                            }
                        }
                    });
                });

   $(function () {
        var picker = $('#datemask').datetimepicker({
            format: 'DD/MM/YYYY',
        });
        picker.on('dp.change', function(e) {
            if (e.date) {
                $('.clear-input').removeClass('d-none');
            } else {
                $('.clear-input').addClass('d-none');
            }
        });

        $('.clear-input').click(function() {
            $('#datemask').val('');
            $('.clear-input').addClass('d-none');

        });
    });
</script>

<!-- Quick Add New User Modal -->
<div class="modal fade" id="quickAddUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="quickAddUserForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa-solid fa-user-plus"></i> Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="quickUserAlert"></div>
                    <div class="row g-2">
                        <div class="col-md-6 mb-2">
                            <label class="form-label">First Name <span class="text-danger">*</span></label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" class="form-control">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6 mb-2">
                            <label class="form-label">Country</label>
                            <?php $quickCountries = App\Model\helpdesk\Utility\CountryCode::orderBy('name')->get(['name', 'phonecode']); ?>
                            <select name="country" id="quick_user_country" class="form-control" onchange="var c=this.options[this.selectedIndex].getAttribute('data-code'); if(c) document.getElementById('quick_user_code').value=c;">
                                <option value="">-- Select Country --</option>
                                @foreach($quickCountries as $qc)
                                <option value="{{ $qc->name }}" data-code="{{ $qc->phonecode }}">{{ $qc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="form-label">Code</label>
                            <input type="text" name="country_code" id="quick_user_code" class="form-control" value="91">
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label">Mobile</label>
                            <input type="text" name="mobile" class="form-control">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Organization</label>
                        <?php $quickOrgs = App\Model\helpdesk\Agent_panel\Organization::orderBy('name')->get(['id', 'name']); ?>
                        <select name="org_id" class="form-control">
                            <option value="">-- Optional --</option>
                            @foreach($quickOrgs as $qo)
                            <option value="{{ $qo->id }}">{{ $qo->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success" id="quickUserSubmitBtn">Create &amp; Select User</button>
                </div>
            </form>
        </div>
    </div>
</div>

@stop



