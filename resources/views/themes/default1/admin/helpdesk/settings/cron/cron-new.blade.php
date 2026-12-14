{!! html()->modelForm($emails, 'PATCH', url('post-scheduler'))->open() !!}
@if (count($errors) > 0)
<div class="alert alert-danger">
    <strong>{{Lang::get('lang.woops')}}</strong> {{Lang::get('lang.theirisproblem')}}<br><br>
    <ul>
        @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif
@if($warn!=="")
<div class="alert alert-warning alert-dismissible">
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    {!!$warn!!}
</div>
@endif
<!-- check whether success or not -->
@if(Session::has('success'))
<div class="alert alert-success alert-dismissible">
    <i class="fa-solid  fa-circle-check"></i>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    {!!Session::get('success')!!}
</div>
@endif
<!-- failure message -->
@if(Session::has('fails'))
<div class="alert alert-danger alert-dismissible">
    <i class="fa-solid fa-ban"></i>
    <b>{!! Lang::get('lang.alert') !!}!</b>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    {!!Session::get('fails')!!}
</div>
@endif
<!--        <div class="alert  alert-dismissible" style="background: #F3F3F3">
    <i class="fa  fa-circle-info"></i>&nbsp;Please set this command in your cron
    {!! $command !!}
</div>-->

<div class="card card-light">
    <div class="card-header">
        <h3 class="card-title">{{Lang::get('lang.cron_settings')}}</h3>
    </div>

    <div class="card-body">
       
        <div class="alert  alert-dismissible" style="background: #F3F3F3">
            <i class="fa-solid  fa-circle-info"></i>&nbsp;Please set this command in your cron
            {!! $shared !!}
        </div>

        <div class="alert  alert-dismissible" style="background: #F3F3F3">
            <i class="fa-solid fa-circle-info"></i>&nbsp;{!!Lang::get('lang.crone-url-message')!!}
            <a href="https://oomnieye-helpdesk.labstackops.top" style="color:black" target="blank">{!!Lang::get('lang.click')!!}</a> {!!Lang::get('lang.check-cron-set')!!}
        </div>
        
        <div class="row">
            
            <div class="col-md-6">
                
                <div class="info-box shadow-sm">
                    <!-- Apply any bg-* class to to the icon to color it -->
                    <span class="info-box-icon bg-info"><i class="fa-solid fa-cloud-download-alt"></i></span>
                    
                    <div class="info-box-content">

                        <div class="row">
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    {!! html()->label(Lang::get('lang.email_fetch'), 'email_fetching') !!}<br>
                                    {!! html()->checkbox('email_fetching', $condition->checkActiveJob()['fetching'], 1)->id('email_fetching') !!}&nbsp;{{Lang::get('lang.fetch_auto-corn')}}
                                </div>

                            </div>
                            <div class="col-md-6" id="fetching">
                                {!! html()->select('fetching-commands', $commands, $condition->getConditionValue('fetching')['condition'])->class('form-control')->id('fetching-command') !!}
                                <div id='fetching-daily-at'>
                                    {!! html()->text('fetching-dailyAt', $condition->getConditionValue('fetching')['at'])->class('form-control') !!}

                                </div>
                            </div>
                        </div>
                    </div>
                </div><!-- /.info-box-content -->
            </div><!-- /.info-box -->

        <div class="col-md-6">

            <div class="info-box shadow-sm">
                <!-- Apply any bg-* class to to the icon to color it -->
                <span class="info-box-icon bg-info"><i class="fa-solid fa-cloud-upload-alt"></i></span>
                <div class="info-box-content">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                {!! html()->label(Lang::get('lang.notification-email'), 'notification_cron') !!}<br>
                                {!! html()->checkbox('notification_cron', $condition->checkActiveJob()['notification'], 1)->id('notification_cron') !!}&nbsp;{{Lang::get('lang.cron_notification')}}
                            </div>
                        </div>
                        <div class="col-md-6" id="notification">
                            {!! html()->select('notification-commands', $commands, $condition->getConditionValue('notification')['condition'])->class('form-control')->id('notification-command') !!}
                            <div id='notification-daily-at'>
                                {!! html()->text('notification-dailyAt', $condition->getConditionValue('notification')['at'])->class('form-control') !!}
                            </div>
                        </div>
                    </div>
                </div><!-- /.info-box-content -->
            </div><!-- /.info-box -->
        </div>            
        </div>

        <div class="row">
            <div class="col-md-6">
            <div class="info-box shadow-sm">
                <!-- Apply any bg-* class to to the icon to color it -->
                <span class="info-box-icon bg-info"><i class="fa-solid fa-circle-check"></i></span>
                <div class="info-box-content">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                {!! html()->label(Lang::get('lang.auto_close_workflow'), 'condition') !!}<br>
                                {!! html()->checkbox('condition', $condition->checkActiveJob()['work'], 1)->id('auto_close') !!}
                                       {{Lang::get('lang.enable_workflow')}}
                            </div>
                        </div>
                        <div class="col-md-6" id="workflow">
                            {!! html()->select('work-commands', $commands, $condition->getConditionValue('work')['condition'])->class('form-control')->id('workflow-command') !!}
                            <div id='workflow-daily-at'>
                                {!! html()->text('workflow-dailyAt', $condition->getConditionValue('work')['at'])->class('form-control') !!}
                            </div>
                        </div>
                    </div>
                </div><!-- /.info-box-content -->
            </div><!-- /.info-box -->
        </div>
        </div>

        <?php
            $repCfg = \App\Http\Controllers\Agent\helpdesk\NotificationController::getReportSettings();
            $allDepts = \App\Model\helpdesk\Agent\Department::orderBy('name')->get();
            $daysOfWeek = ['0' => 'Sunday', '1' => 'Monday', '2' => 'Tuesday', '3' => 'Wednesday', '4' => 'Thursday', '5' => 'Friday', '6' => 'Saturday'];
        ?>
        <hr class="my-3">
        <div class="card card-outline card-primary mb-0">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="card-title mb-0"><i class="fa-solid fa-chart-pie"></i> Daily &amp; Weekly Ticket Summary Report (Branded Email)</h5>
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <input type="email" id="test_report_email" class="form-control form-control-sm" style="width:220px;" placeholder="Test email (default: yours)" value="{{ Auth::user()->email ?? '' }}">
                    <button type="button" id="send_test_report_btn" class="btn btn-sm btn-outline-primary">
                        <i class="fa-solid fa-paper-plane"></i> Send Test Report Now
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div id="test_report_alert" class="mb-2"></div>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="ticket_report_daily_enabled" name="ticket_report_daily_enabled" value="1" {{ $repCfg['daily_enabled'] === '1' ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold" for="ticket_report_daily_enabled">Enable Daily Summary Report</label>
                        </div>
                        <div class="mt-2">
                            <label class="form-label mb-1">Daily Send Time (IST)</label>
                            <input type="time" name="ticket_report_daily_time" class="form-control form-control-sm" value="{{ $repCfg['daily_time'] }}">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="ticket_report_weekly_enabled" name="ticket_report_weekly_enabled" value="1" {{ $repCfg['weekly_enabled'] === '1' ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold" for="ticket_report_weekly_enabled">Enable Weekly Summary Report</label>
                        </div>
                        <div class="row g-2 mt-1">
                            <div class="col-7">
                                <label class="form-label mb-1">Day</label>
                                <select name="ticket_report_weekly_day" class="form-select form-select-sm">
                                    @foreach($daysOfWeek as $dKey => $dLabel)
                                        <option value="{{ $dKey }}" {{ (string) $repCfg['weekly_day'] === (string) $dKey ? 'selected' : '' }}>{{ $dLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-5">
                                <label class="form-label mb-1">Time (IST)</label>
                                <input type="time" name="ticket_report_weekly_time" class="form-control form-control-sm" value="{{ $repCfg['weekly_time'] }}">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-check mt-1">
                            <input type="checkbox" class="form-check-input" id="ticket_report_send_dept_leads" name="ticket_report_send_dept_leads" value="1" {{ $repCfg['send_dept_leads'] === '1' ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold" for="ticket_report_send_dept_leads">Send to Department Leads / Managers</label>
                            <small class="d-block text-muted">Each Department Lead receives only their own department's summary &amp; agent breakdown.</small>
                        </div>
                    </div>
                </div>

                <label class="form-label fw-bold">External &amp; Custom Recipients</label>
                <table class="table table-bordered table-sm align-middle mb-2" id="report-recipients-table">
                    <thead class="table-light">
                        <tr>
                            <th>Email Address</th>
                            <th>Department Scope</th>
                            <th>Frequency</th>
                            <th style="width:70px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($repCfg['recipients'] as $rec)
                        <tr>
                            <td><input type="email" name="report_rec_email[]" class="form-control form-control-sm" value="{{ $rec['email'] ?? '' }}" placeholder="name@company.com"></td>
                            <td>
                                <select name="report_rec_dept[]" class="form-select form-select-sm">
                                    <option value="all" {{ ($rec['department_id'] ?? 'all') === 'all' ? 'selected' : '' }}>All Departments</option>
                                    @foreach($allDepts as $d)
                                        <option value="{{ $d->id }}" {{ (string) ($rec['department_id'] ?? '') === (string) $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <select name="report_rec_freq[]" class="form-select form-select-sm">
                                    <option value="daily" {{ ($rec['frequency'] ?? 'daily') === 'daily' ? 'selected' : '' }}>Daily</option>
                                    <option value="weekly" {{ ($rec['frequency'] ?? '') === 'weekly' ? 'selected' : '' }}>Weekly</option>
                                    <option value="both" {{ ($rec['frequency'] ?? '') === 'both' ? 'selected' : '' }}>Both (Daily + Weekly)</option>
                                </select>
                            </td>
                            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-rec-row"><i class="fa-solid fa-trash"></i></button></td>
                        </tr>
                        @empty
                        @endforelse
                    </tbody>
                </table>
                <button type="button" id="add-report-recipient" class="btn btn-sm btn-outline-success">
                    <i class="fa-solid fa-plus"></i> Add External Recipient
                </button>
            </div>
        </div>

    </div>
    <div class="card-footer">
        {!! html()->submit(Lang::get('lang.submit'))->class('btn btn-primary') !!}
    </div>
</div>
{!! html()->form()->close() !!}
<script>
    $(document).ready(function () {
        var deptOptionsHtml = '<option value="all">All Departments</option>@foreach($allDepts as $d)<option value="{{ $d->id }}">{{ e($d->name) }}</option>@endforeach';
        $('#add-report-recipient').on('click', function () {
            var row = '<tr>' +
                '<td><input type="email" name="report_rec_email[]" class="form-control form-control-sm" placeholder="name@company.com"></td>' +
                '<td><select name="report_rec_dept[]" class="form-select form-select-sm">' + deptOptionsHtml + '</select></td>' +
                '<td><select name="report_rec_freq[]" class="form-select form-select-sm"><option value="daily">Daily</option><option value="weekly">Weekly</option><option value="both">Both (Daily + Weekly)</option></select></td>' +
                '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-rec-row"><i class="fa-solid fa-trash"></i></button></td>' +
                '</tr>';
            $('#report-recipients-table tbody').append(row);
        });
        $(document).on('click', '.remove-rec-row', function () {
            $(this).closest('tr').remove();
        });
        $('#send_test_report_btn').on('click', function () {
            var $btn = $(this);
            $btn.prop('disabled', true);
            $('#test_report_alert').empty();
            $.ajax({
                type: 'POST',
                url: "{{ route('admin.report.test-send') }}",
                data: {
                    _token: "{{ csrf_token() }}",
                    test_email: $('#test_report_email').val(),
                    mode: $('#ticket_report_weekly_enabled').is(':checked') && !$('#ticket_report_daily_enabled').is(':checked') ? 'weekly' : 'daily'
                },
                success: function (res) {
                    $btn.prop('disabled', false);
                    var cls = (res && res.ok) ? 'alert-success' : 'alert-warning';
                    $('#test_report_alert').html('<div class="alert ' + cls + ' py-2 mb-0">' + (res.message || 'Done') + '</div>');
                },
                error: function (xhr) {
                    $btn.prop('disabled', false);
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error sending test report.';
                    $('#test_report_alert').html('<div class="alert alert-danger py-2 mb-0">' + msg + '</div>');
                }
            });
        });
    });
    $(document).ready(function () {
        var checked = $("#email_fetching").is(':checked');
        check(checked, 'email_fetching');
        $("#email_fetching").on('click', function () {
            checked = $("#email_fetching").is(':checked');
            check(checked);
        });
        var command = $("#fetching-command").val();
        showDailyAt(command);
        $("#fetching-command").on('change', function () {
            command = $("#fetching-command").val();
            showDailyAt(command);
        });
        function check(checked, id) {
            if (checked) {
                $("#fetching").show();
            } else {
                $("#fetching").hide();
            }
        }
        function showDailyAt(command) {
            if (command === 'dailyAt') {
                $("#fetching-daily-at").show();
            } else {
                $("#fetching-daily-at").hide();
            }
        }
    });
    $(document).ready(function () {
        var checked = $("#notification_cron").is(':checked');
        check(checked, 'notification_cron');
        $("#notification_cron").on('click', function () {
            checked = $("#notification_cron").is(':checked');
            check(checked);
        });
        var command = $("#notification-command").val();
        showDailyAt(command);
        $("#notification-command").on('change', function () {
            command = $("#notification-command").val();
            showDailyAt(command);
        });
        function check(checked, id) {
            if (checked) {
                $("#notification").show();
            } else {
                $("#notification").hide();
            }
        }
        function showDailyAt(command) {
            if (command === 'dailyAt') {
                $("#notification-daily-at").show();
            } else {
                $("#notification-daily-at").hide();
            }
        }
    });
    $(document).ready(function () {
        var checked = $("#auto_close").is(':checked');
        check(checked, 'auto_close');
        $("#auto_close").on('click', function () {
            checked = $("#auto_close").is(':checked');
            check(checked);
        });
        var command = $("#workflow-command").val();
        showDailyAt(command);
        $("#workflow-command").on('change', function () {
            command = $("#workflow-command").val();
            showDailyAt(command);
        });
        function check(checked, id) {
            if (checked) {
                $("#workflow").show();
            } else {
                $("#workflow").hide();
            }
        }
        function showDailyAt(command) {
            if (command == 'dailyAt') {
                $("#workflow-daily-at").show();
            } else {
                $("#workflow-daily-at").hide();
            }
        }
    });
//follow up
     $(document).ready(function () {
        var checked = $("#notification_cron1").is(':checked');
        check(checked, 'notification_cron1');
        $("#notification_cron1").on('click', function () {
            checked = $("#notification_cron1").is(':checked');
            check(checked);
        });
        var command = $("#notification-command1").val();
        showDailyAt(command);
        $("#notification-command1").on('change', function () {
            command = $("#notification-command1").val();
            showDailyAt(command);
        });
        function check(checked, id) {
            if (checked) {
                $("#notification1").show();
            } else {
                $("#notification1").hide();
            }
        }
        function showDailyAt(command) {
            if (command === 'dailyAt') {
                $("#notification-daily-at1").show();
            } else {
                $("#notification-daily-at1").hide();
            }
        }
    });
</script>
