@extends('layouts.app')

@section('title_full', __('Quick Replies') . ' - ' . $mailbox->name)

@section('sidebar')
    @include('partials/sidebar_menu_toggle')
    @include('ddchatextended::admin/partials/sidebar')
@endsection

@section('content')
    <div class="section-heading">
        {{ __('Quick Replies / Canned Responses') }}
    </div>

    <div class="col-xs-12 margin-top">
        <div class="panel panel-default">
            <div class="panel-heading" style="display: flex; justify-content: space-between; align-items: center;">
                <h3 class="panel-title">{{ __('Manage Canned Responses') }}</h3>
                <button class="btn btn-success btn-xs" id="add-row-btn"><i class="glyphicon glyphicon-plus"></i> {{ __('Add Reply') }}</button>
            </div>
            <div class="panel-body">
                <form method="POST" action="{{ route('ddchatextended.canned_responses.save', ['mailbox_id' => $mailbox->id]) }}">
                    {{ csrf_field() }}

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="canned-table">
                            <thead>
                                <tr>
                                    <th style="width: 25%;">{{ __('Shortcut Key / Title') }}</th>
                                    <th>{{ __('Full Reply Text') }}</th>
                                    <th style="width: 20%;">{{ __('Category') }}</th>
                                    <th style="width: 80px; text-align: center;">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody id="canned-list">
                                @if (empty($canned_responses))
                                    <tr class="empty-row">
                                        <td colspan="4" class="text-center text-muted" style="padding: 20px;">
                                            {{ __('No canned responses defined yet. Click "Add Reply" to create one.') }}
                                        </td>
                                    </tr>
                                @else
                                    @foreach ($canned_responses as $index => $rep)
                                        <tr>
                                            <td>
                                                <input type="text" class="form-control" name="responses[{{ $index }}][title]" value="{{ $rep['title'] }}" placeholder="e.g. !hello" required />
                                            </td>
                                            <td>
                                                <textarea class="form-control" name="responses[{{ $index }}][body]" rows="2" placeholder="Canned message body..." required>{{ $rep['body'] }}</textarea>
                                            </td>
                                            <td>
                                                <input type="text" class="form-control" name="responses[{{ $index }}][category]" value="{{ $rep['category'] ?? '' }}" placeholder="e.g. general" />
                                            </td>
                                            <td style="text-align: center; vertical-align: middle;">
                                                <button type="button" class="btn btn-danger btn-xs remove-row-btn"><i class="glyphicon glyphicon-trash"></i></button>
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>

                    <div class="margin-top-20">
                        <button type="submit" class="btn btn-primary">{{ __('Save Responses') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('javascript')
    @parent
    $(document).ready(function() {
        var $cannedList = $('#canned-list');
        var rowIndex = {{ count($canned_responses) }};

        $('#add-row-btn').click(function(e) {
            e.preventDefault();
            $('.empty-row').remove();

            var rowHtml = '<tr>' +
                '<td>' +
                '<input type="text" class="form-control" name="responses[' + rowIndex + '][title]" placeholder="e.g. !hello" required />' +
                '</td>' +
                '<td>' +
                '<textarea class="form-control" name="responses[' + rowIndex + '][body]" rows="2" placeholder="Canned message body..." required></textarea>' +
                '</td>' +
                '<td>' +
                '<input type="text" class="form-control" name="responses[' + rowIndex + '][category]" placeholder="e.g. general" />' +
                '</td>' +
                '<td style="text-align: center; vertical-align: middle;">' +
                '<button type="button" class="btn btn-danger btn-xs remove-row-btn"><i class="glyphicon glyphicon-trash"></i></button>' +
                '</td>' +
                '</tr>';

            $cannedList.append(rowHtml);
            rowIndex++;
        });

        $(document).on('click', '.remove-row-btn', function() {
            $(this).closest('tr').remove();
            if ($cannedList.children('tr').length === 0) {
                $cannedList.html('<tr class="empty-row"><td colspan="4" class="text-center text-muted" style="padding: 20px;">' +
                    '{{ __("No canned responses defined yet. Click \"Add Reply\" to create one.") }}' +
                    '</td></tr>');
            }
        });
    });
@endsection
