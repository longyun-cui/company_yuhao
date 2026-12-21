<script>
    function Datatable__for__Order_List__Financial_Overview($tableId)
    {
        let $that = $($tableId);
        let $datatable_wrapper = $that.parents('.datatable-wrapper');
        let $tableSearch = $datatable_wrapper.find('.datatable-search-box');

        $($tableId).DataTable({
            "aLengthMenu": [[20, 50, 200], ["20", "50", "200"]],
            "processing": true,
            "serverSide": true,
            "searching": true,
            "pagingType": "simple_numbers",
            "sDom": '<"dataTables_length_box"l> <"dataTables_info_box"i> <"dataTables_paginate_box"p> <t>',
            "order": [],
            "orderCellsTop": true,
            "scrollX": true,
//                "scrollY": true,
            "scrollY": ($(document).height() - 298)+"px",
            "scrollCollapse": true,
            "showRefresh": true,
            "ajax": {
                'url': "{{ url('/o1/order/order-list/datatable-query') }}",
                "type": 'POST',
                "dataType" : 'json',
                "data": function (d) {
                    d._token = $('meta[name="_token"]').attr('content');
                    d.id = $tableSearch.find('input[name="order-id"]').val();
                    d.remark = $tableSearch.find('input[name="order-remark"]').val();
                    d.description = $tableSearch.find('input[name="order-description"]').val();
                    d.status = $tableSearch.find('select[name="order-status"]').val();
                    d.month = $tableSearch.find('select[name="order-month"]').val();
                    d.assign_date = $tableSearch.find('input[name="order-assign-date"]').val();
                    d.task_date = $tableSearch.find('input[name="order-task-date"]').val();
                    d.date_start = $tableSearch.find('input[name="order-start"]').val();
                    d.date_ended = $tableSearch.find('input[name="order-ended"]').val();
                    d.name = $tableSearch.find('input[name="order-name"]').val();
                    d.title = $tableSearch.find('input[name="order-title"]').val();
                    d.keyword = $tableSearch.find('input[name="order-keyword"]').val();
                    d.staff = $tableSearch.find('select[name="order-staff"]').val();
                    d.client = $tableSearch.find('select[name="order-client"]').val();
                    d.project = $tableSearch.find('select[name="order-project"]').val();
                    d.car = $tableSearch.find('select[name="order-car"]').val();
                    d.trailer = $tableSearch.find('select[name="order-trailer"]').val();
                    d.car_type = $tableSearch.find('select[name="order-car-type"]').val();
                    d.car_owner_type = $tableSearch.find('select[name="order-car-owner-type"]').val();
                    d.external_car = $tableSearch.find('input[name="order-external-car"]').val();
                    d.inspected_status = $tableSearch.find('select[name="order-inspected-status"]').val();
                    d.inspected_result = $tableSearch.find('select[name="order-inspected-result[]"]').val();
                    d.delivered_status = $tableSearch.find('select[name="order-delivered-status"]').val();
                    d.delivered_result = $tableSearch.find('select[name="order-delivered-result[]"]').val();
                },
            },
            "fixedColumns": {

                "leftColumns": "@if($is_mobile_equipment) 1 @else 8 @endif",
                "rightColumns": "@if($is_mobile_equipment) 0 @else 1 @endif"

            },
            "columnDefs": [
            ],
            "columns": [
                {
                    "title": "ID",
                    "className": "",
                    "width": "60px",
                    "data": "id",
                    "orderable": true,
                    "orderSequence": ["desc", "asc"],
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        if(true)
                        {
                            $(nTd).attr('data-id',row.id);
                            $(nTd).attr('data-name','ID');
                            $(nTd).attr('data-key','id');
                            $(nTd).attr('data-value',data);

                            $(nTd).addClass('order--item--page--control');
                            $(nTd).data('title','工单 '+data);
                        }
                    },
                    render: function(data, type, row, meta) {
                        return data;
                    }
                },
                {
                    "title": "标记",
                    "className": "",
                    "width": "40px",
                    "data": "marker",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        if(row.is_completed != 1)
                        {
                            $(nTd).addClass('modal-show--for--info-select-set');
                            $(nTd).attr('data-id',row.id).attr('data-name','订单类型');
                            $(nTd).attr('data-key','car_owner_type').attr('data-value',data);
                            $(nTd).attr('data-column-name','订单类型');
                            if(data) $(nTd).attr('data-operate-type','edit');
                            else $(nTd).attr('data-operate-type','add');
                        }
                    },
                    render: function(data, type, row, meta) {
                        if(data == '完成')
                        {
                            return '<i class="fa fa-check-square-o text-green"></i>';
                        }
                        else if(data == '已核对')
                        {
                            return '<i class="fa fa-check-square-o text-red"></i>';
                        }
                        else if(data == 11)
                        {
                            return '<small class="btn-xs bg-purple">外请</small>';
                        }
                        else return '<i class="fa fa-square-o text-black"></i>';
                    }
                },
                {
                    "title": "类型",
                    "className": "",
                    "width": "60px",
                    "data": "order_type",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        if(row.is_completed != 1)
                        {
                            $(nTd).addClass('modal-show--for--info-select-set');
                            $(nTd).attr('data-id',row.id).attr('data-name','订单类型');
                            $(nTd).attr('data-key','car_owner_type').attr('data-value',data);
                            $(nTd).attr('data-column-name','订单类型');
                            if(data) $(nTd).attr('data-operate-type','edit');
                            else $(nTd).attr('data-operate-type','add');
                        }
                    },
                    render: function(data, type, row, meta) {
                        if(row.car_owner_type == 1)
                        {
                            return '<small class="btn-xs bg-green">自有</small>';
                        }
                        else if(row.car_owner_type == 9)
                        {
                            return '<small class="btn-xs bg-orange">共建</small>';
                        }
                        else if(row.car_owner_type == 11)
                        {
                            return '<small class="btn-xs bg-purple">外请</small>';
                        }
                        else return "有误";
                    }
                },
                {
                    "title": "派车日期",
                    "name": 'assign_date',
                    "data": 'assign_date',
                    "className": "",
                    "width": "80px",
                    "orderable": true,
                    "orderSequence": ["desc", "asc"],
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        if(row.is_completed != 1)
                        {
                            var $assign_time_value = '';
                            if(data)
                            {
                                var $date = new Date(data*1000);
                                var $year = $date.getFullYear();
                                var $month = ('00'+($date.getMonth()+1)).slice(-2);
                                var $day = ('00'+($date.getDate())).slice(-2);
                                $assign_time_value = $year+'-'+$month+'-'+$day;
                            }

                            $(nTd).addClass('modal-show--for--info-time-set');
                            $(nTd).attr('data-id',row.id).attr('data-name','派车日期');
                            $(nTd).attr('data-key','assign_time').attr('data-value',$assign_time_value);
                            $(nTd).attr('data-column-name','派车日期');
                            $(nTd).attr('data-time-type','date');
                            if(data) $(nTd).attr('data-operate-type','edit');
                            else $(nTd).attr('data-operate-type','add');
                        }
                    },
                    render: function(data, type, row, meta) {
                        return data;
                        // if(!data) return '';
                        //
                        // var $date = new Date(data*1000);
                        // var $year = $date.getFullYear();
                        // var $month = ('00'+($date.getMonth()+1)).slice(-2);
                        // var $day = ('00'+($date.getDate())).slice(-2);
                        // var $hour = ('00'+$date.getHours()).slice(-2);
                        // var $minute = ('00'+$date.getMinutes()).slice(-2);
                        // var $second = ('00'+$date.getSeconds()).slice(-2);
                        //
                        // var $currentYear = new Date().getFullYear();
                        // if($year == $currentYear) return $month+'-'+$day;
                        // else return $year+'-'+$month+'-'+$day;
                    }
                },
                {
                    "title": "任务日期",
                    "name": 'task_date',
                    "data": 'task_date',
                    "className": "",
                    "width": "80px",
                    "orderable": true,
                    "orderSequence": ["desc", "asc"],
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        if(row.is_completed != 1)
                        {
                            var $assign_time_value = '';
                            if(data)
                            {
                                var $date = new Date(data*1000);
                                var $year = $date.getFullYear();
                                var $month = ('00'+($date.getMonth()+1)).slice(-2);
                                var $day = ('00'+($date.getDate())).slice(-2);
                                $assign_time_value = $year+'-'+$month+'-'+$day;
                            }

                            $(nTd).addClass('modal-show--for--info-time-set');
                            $(nTd).attr('data-id',row.id).attr('data-name','派车日期');
                            $(nTd).attr('data-key','assign_time').attr('data-value',$assign_time_value);
                            $(nTd).attr('data-column-name','派车日期');
                            $(nTd).attr('data-time-type','date');
                            if(data) $(nTd).attr('data-operate-type','edit');
                            else $(nTd).attr('data-operate-type','add');
                        }
                    },
                    render: function(data, type, row, meta) {
                        return data;
                        // if(!data) return '';
                        //
                        // var $date = new Date(data*1000);
                        // var $year = $date.getFullYear();
                        // var $month = ('00'+($date.getMonth()+1)).slice(-2);
                        // var $day = ('00'+($date.getDate())).slice(-2);
                        // var $hour = ('00'+$date.getHours()).slice(-2);
                        // var $minute = ('00'+$date.getMinutes()).slice(-2);
                        // var $second = ('00'+$date.getSeconds()).slice(-2);
                        //
                        // var $currentYear = new Date().getFullYear();
                        // if($year == $currentYear) return $month+'-'+$day;
                        // else return $year+'-'+$month+'-'+$day;
                    }
                },
                {
                    "title": "项目",
                    "data": "project_id",
                    "className": "",
                    "width": "72px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        if(row.is_completed != 1)
                        {
                            $(nTd).addClass('modal-show--for--info-select2-set');
                            $(nTd).attr('data-id',row.id).attr('data-name','客户');
                            $(nTd).attr('data-key','client_id').attr('data-value',data);
                            if(row.project_er == null) $(nTd).attr('data-option-name','未指定');
                            else {
                                if(row.project_er) $(nTd).attr('data-option-name',row.project_er.name);
                                else $(nTd).attr('data-option-name','');
                            }
                            $(nTd).attr('data-column-name','项目');
                            if(row.client_id) $(nTd).attr('data-operate-type','edit');
                            else $(nTd).attr('data-operate-type','add');
                        }
                    },
                    render: function(data, type, row, meta) {
                        if(row.project_er)
                        {
                            // return '<a href="javascript:void(0);" class="text-black">'+row.project_er.name+'</a>';
                            // return '<a class="project-control" data-id="'+row.project_id+'" data-title="'+row.project_er.name+'">'+row.project_er.name+'</a>';
                            return row.project_er.name;
                        }
                        else return '未指定';
                    }
                },
                {
                    "title": "车辆",
                    "data": "car_id",
                    "className": "",
                    "width": "80px",
                    "orderable": true,
                    "orderSequence": ["desc", "asc"],
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        if(row.is_completed != 1)
                        {
                            if(row.car_owner_type == 1 || row.car_owner_type == 11 || row.car_owner_type == 41)
                            {
                                $(nTd).addClass('modal-show--for--info-select2-set');
                                $(nTd).attr('data-id',row.id).attr('data-name','车辆');
                                $(nTd).attr('data-key','car_id').attr('data-value',row.car_id);
                                if(row.car_er == null) $(nTd).attr('data-option-name','未指定');
                                else $(nTd).attr('data-option-name',row.car_er.name);
                                $(nTd).attr('data-column-name','车辆');
                                if(row.car_id) $(nTd).attr('data-operate-type','edit');
                                else $(nTd).attr('data-operate-type','add');
                            }
                            else if(row.car_owner_type == 61)
                            {
                                $(nTd).addClass('modal-show--for--info-text-set');
                                $(nTd).attr('data-id',row.id).attr('data-name','车辆');
                                $(nTd).attr('data-key','outside_car').attr('data-value',row.outside_car);
                                $(nTd).attr('data-column-name','车辆');
                                if(row.outside_car) $(nTd).attr('data-operate-type','edit');
                                else $(nTd).attr('data-operate-type','add');
                            }
                        }
                    },
                    render: function(data, type, row, meta) {
                        var car_html = '';
                        if(row.car_owner_type == 1 || row.car_owner_type == 9)
                        {
                            if(row.car_er != null)
                            {
                                // car_html = '<a class="car-control" data-id="'+row.car_id+'" data-title="'+row.car_er.name+'">'+row.car_er.name+'</a>';
                                car_html = row.car_er.car_name;
                            }
                        }
                        else
                        {
                            car_html = row.external_car;
                        }
                        return car_html;
                    }
                },
                {
                    "title": "车挂",
                    "data": "trailer_id",
                    "className": "",
                    "width": "80px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        if(row.is_completed != 1)
                        {
                            if(row.car_owner_type == 1 || row.car_owner_type == 11 || row.car_owner_type == 41)
                            {
                                $(nTd).addClass('modal-show--for--info-select2-set');
                                $(nTd).attr('data-id',row.id).attr('data-name','车挂');
                                $(nTd).attr('data-key','trailer_id').attr('data-value',row.trailer_id);
                                if(row.trailer_er == null) $(nTd).attr('data-option-name','未指定');
                                else $(nTd).attr('data-option-name',row.trailer_er.name);
                                $(nTd).attr('data-column-name','车挂');
                                if(row.trailer_id) $(nTd).attr('data-operate-type','edit');
                                else $(nTd).attr('data-operate-type','add');
                            }
                            else if(row.car_owner_type == 61)
                            {
                                $(nTd).addClass('modal-show--for--info-text-set');
                                $(nTd).attr('data-id',row.id).attr('data-name','车挂');
                                $(nTd).attr('data-key','outside_trailer').attr('data-value',row.outside_trailer);
                                $(nTd).attr('data-column-name','车挂');
                                if(row.outside_car) $(nTd).attr('data-operate-type','edit');
                                else $(nTd).attr('data-operate-type','add');
                            }
                        }
                    },
                    render: function(data, type, row, meta) {
                        var trailer_text = '';
                        var trailer_html = '';
                        if(row.car_owner_type == 1 || row.car_owner_type == 9)
                        {
                            if(row.trailer_er != null)
                            {
                                trailer_text = row.trailer_er.name;
                                // if(row.trailer_er.sub_name) trailer_text += ''+row.trailer_er.sub_name+'';
                                // trailer_html = '<a href="javascript:void(0);" class="text-black">'+trailer_text+'</a>';
                                trailer_html = trailer_text;
                            }
                        }
                        else
                        {
                            trailer_html = row.external_trailer;
                        }
                        return trailer_html;
                    }
                },



                {
                    "title": "车型",
                    "name": "car_type",
                    "data": "car_type",
                    "className": "",
                    "width": "50px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        if(row.is_completed != 1)
                        {
                            $(nTd).addClass('modal-show--for--info-text-set');
                            $(nTd).attr('data-id',row.id).attr('data-name','车型');
                            $(nTd).attr('data-key','car_type').attr('data-value',data);
                            $(nTd).attr('data-column-name','车型');
                            $(nTd).attr('data-text-type','text');
                            if(data) $(nTd).attr('data-operate-type','edit');
                            else $(nTd).attr('data-operate-type','add');
                        }
                    },
                    render: function(data, type, row, meta) {
                        return data;
                    }
                },

                {
                    "title": "任务编号",
                    "name": "task_number",
                    "data": "task_number",
                    "className": "",
                    "width": "100px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        if(row.is_completed != 1)
                        {
                            $(nTd).addClass('modal-show--for--info-text-set');
                            $(nTd).attr('data-id',row.id).attr('data-name','任务编号');
                            $(nTd).attr('data-key','task_number').attr('data-value',data);
                            $(nTd).attr('data-column-name','任务编号');
                            $(nTd).attr('data-text-type','text');
                            if(data) $(nTd).attr('data-operate-type','edit');
                            else $(nTd).attr('data-operate-type','add');
                        }
                    },
                    render: function(data, type, row, meta) {
                        return data;
                    }
                },


                {
                    "title": "出发地",
                    "data": "transport_departure_place",
                    "className": "text-left",
                    "width": "100px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        if(row.is_completed != 1)
                        {
                            $(nTd).attr('data-id',row.id);
                            $(nTd).attr('data-name','出发地');
                            $(nTd).attr('data-key','departure_place');
                            $(nTd).attr('data-value',data);
                            $(nTd).attr('data-column-name','出发地');

                            $(nTd).addClass('modal-show--for--info-text-set');
                            $(nTd).attr('data-text-type','text');
                            if(data) $(nTd).attr('data-operate-type','edit');
                            else $(nTd).attr('data-operate-type','add');
                        }
                    },
                    render: function(data, type, row, meta) {
                        return data == null ? '--' : data;
                    }
                },
                {
                    "title": "目的地",
                    "data": "transport_destination_place",
                    "className": "text-left",
                    "width": "100px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        if(row.is_completed != 1)
                        {
                            $(nTd).attr('data-id',row.id);
                            $(nTd).attr('data-name','目的地');
                            $(nTd).attr('data-key','destination_place');
                            $(nTd).attr('data-value',data);
                            $(nTd).attr('data-column-name','目的地');

                            $(nTd).addClass('modal-show--for--info-text-set');
                            $(nTd).attr('data-text-type','text');
                            if(data) $(nTd).attr('data-operate-type','edit');
                            else $(nTd).attr('data-operate-type','add');
                        }
                    },
                    render: function(data, type, row, meta) {
                        return data == null ? '--' : data;
                    }
                },
                // {
                //     "title": "线路",
                //     "data": "transport_route",
                //     "className": "",
                //     "width": "60px",
                //     "orderable": false,
                //     "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                //         if(row.is_completed != 1)
                //         {
                //             $(nTd).attr('data-id',row.id);
                //             $(nTd).attr('data-name','线路');
                //             $(nTd).attr('data-key','transport_route');
                //             $(nTd).attr('data-value',data);
                //             $(nTd).attr('data-column-name','线路');
                //
                //             $(nTd).addClass('modal-show--for--info-text-set');
                //             $(nTd).attr('data-text-type','text');
                //             if(data) $(nTd).attr('data-operate-type','edit');
                //             else $(nTd).attr('data-operate-type','add');
                //         }
                //     },
                //     render: function(data, type, row, meta) {
                //         return data == null ? '--' : data;
                //     }
                // },

                {
                    "title": "距离",
                    "name": "transport_distance",
                    "data": "transport_distance",
                    "className": "bg-route",
                    "width": "60px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        if(row.is_completed != 1)
                        {
                            $(nTd).addClass('modal-show--for--info-text-set');
                            $(nTd).attr('data-id',row.id).attr('data-name','距离');
                            $(nTd).attr('data-key','transport_distance').attr('data-value',data);
                            $(nTd).attr('data-column-name','距离');
                            $(nTd).attr('data-text-type','text');
                            if(data) $(nTd).attr('data-operate-type','edit');
                            else $(nTd).attr('data-operate-type','add');
                        }
                    },
                    render: function(data, type, row, meta) {
                        if(!data) return '';
                        else return data;
                    }
                },

                {
                    "title": "运费",
                    "data": "freight_amount",
                    "className": "text-center bg-fee",
                    "width": "60px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        $(nTd).attr('data-id',row.id);
                        $(nTd).attr('data-name','运费');
                        $(nTd).attr('data-key','freight_amount');
                        $(nTd).attr('data-value',parseFloat(data));
                        $(nTd).attr('data-column-name','运费');
                        $(nTd).addClass('color-blue');
                        $(nTd).addClass('_bold');

                        if(row.is_completed != 1)
                        {
                            $(nTd).addClass('modal-show--for--info-text-set');
                            $(nTd).attr('data-text-type','text');
                            if(data) $(nTd).attr('data-operate-type','edit');
                            else $(nTd).attr('data-operate-type','add');
                        }
                    },
                    render: function(data, type, row, meta) {
                        var $data = parseFloat(data);
                        if($data) return $data;
                        else return '--';
                    }
                },
                {
                    "title": "油卡",
                    "data": "freight_oil_card_amount",
                    "className": "text-center bg-fee",
                    "width": "60px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        $(nTd).attr('data-id',row.id);
                        $(nTd).attr('data-name','油卡');
                        $(nTd).attr('data-key','freight_oil_card_amount');
                        $(nTd).attr('data-value',parseFloat(data));
                        $(nTd).attr('data-column-name','运价');
                        $(nTd).addClass('color-blue');
                        $(nTd).addClass('_bold');

                        if(row.is_completed != 1)
                        {
                            $(nTd).addClass('modal-show--for--info-text-set');
                            $(nTd).attr('data-text-type','text');
                            if(data) $(nTd).attr('data-operate-type','edit');
                            else $(nTd).attr('data-operate-type','add');
                        }
                    },
                    render: function(data, type, row, meta) {
                        var $data = parseFloat(data);
                        if($data) return $data;
                        else return '--';
                    }
                },
                {
                    "title": "串点费·收",
                    "data": "freight_extra_amount",
                    "className": "text-center bg-fee",
                    "width": "60px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        $(nTd).attr('data-id',row.id);
                        $(nTd).attr('data-name','串点费');
                        $(nTd).attr('data-key','freight_extra_amount');
                        $(nTd).attr('data-value',parseFloat(data));
                        $(nTd).attr('data-column-name','串点费');
                        $(nTd).addClass('color-blue');
                        $(nTd).addClass('_bold');

                        if(row.is_completed != 1)
                        {
                            $(nTd).addClass('modal-show--for--info-text-set');
                            $(nTd).attr('data-text-type','text');
                            if(data) $(nTd).attr('data-operate-type','edit');
                            else $(nTd).attr('data-operate-type','add');
                        }
                    },
                    render: function(data, type, row, meta) {
                        var $data = parseFloat(data);
                        if($data) return $data;
                        else return '--';
                    }
                },
                {
                    "title": "请车价",
                    "data": "external_car_price",
                    "className": "text-center bg-fee",
                    "width": "60px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        $(nTd).attr('data-id',row.id);
                        $(nTd).attr('data-name','请车价');
                        $(nTd).attr('data-key','external_car_price');
                        $(nTd).attr('data-value',parseFloat(data));
                        $(nTd).attr('data-column-name','请车价');
                        $(nTd).addClass('color-blue');
                        $(nTd).addClass('_bold');

                        if(row.is_completed != 1)
                        {
                            $(nTd).addClass('modal-show--for--info-text-set');
                            $(nTd).attr('data-text-type','text');
                            if(data) $(nTd).attr('data-operate-type','edit');
                            else $(nTd).attr('data-operate-type','add');
                        }
                    },
                    render: function(data, type, row, meta) {
                        var $data = parseFloat(data);
                        if($data) return $data;
                        else return '--';
                    }
                },
                {
                    "title": "开票费",
                    "name": "financial_cost_for_invoice",
                    "data": "financial_cost_for_invoice",
                    "className": "text-center bg-fee",
                    "width": "60px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        $(nTd).attr('data-id',row.id);
                        $(nTd).attr('data-name','开票费');
                        $(nTd).attr('data-key','financial_cost_for_invoice');
                        $(nTd).attr('data-value',parseFloat(data));
                        $(nTd).addClass('color-red');
                    },
                    render: function(data, type, row, meta) {
                        var $data = parseFloat(data);
                        if($data) return $data;
                        else return '--';
                    }
                },
                {
                    "title": "信息费",
                    "name": "financial_fee_for_information",
                    "data": "financial_fee_for_information",
                    "className": "text-center bg-fee",
                    "width": "60px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        $(nTd).attr('data-id',row.id);
                        $(nTd).attr('data-name','信息费');
                        $(nTd).attr('data-key','financial_fee_for_information');
                        $(nTd).attr('data-value',parseFloat(data));
                        $(nTd).addClass('color-red');
                    },
                    render: function(data, type, row, meta) {
                        var $data = parseFloat(data);
                        if($data) return $data;
                        else return '--';
                    }
                },
                {
                    "title": "燃料费",
                    "name": "financial_cost_for_fuel",
                    "data": "financial_cost_for_fuel",
                    "className": "text-center bg-fee",
                    "width": "60px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        $(nTd).attr('data-id',row.id);
                        $(nTd).attr('data-name','燃料费');
                        $(nTd).attr('data-key','financial_cost_for_fuel');
                        $(nTd).attr('data-value',parseFloat(data));
                        $(nTd).addClass('color-red');
                    },
                    render: function(data, type, row, meta) {
                        var $data = parseFloat(data);
                        if($data) return $data;
                        else return '--';
                    }
                },
                {
                    "title": "过路费",
                    "name": "financial_cost_for_toll",
                    "data": "financial_cost_for_toll",
                    "className": "text-center bg-fee",
                    "width": "60px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        $(nTd).attr('data-id',row.id);
                        $(nTd).attr('data-name','过路费');
                        $(nTd).attr('data-key','financial_fee_for_toll_total');
                        $(nTd).attr('data-value',parseFloat(data));
                        $(nTd).addClass('color-red');
                    },
                    render: function(data, type, row, meta) {
                        var $data = parseFloat(data);
                        if($data) return $data;
                        else return '--';
                    }
                },
                {
                    "title": "司机费",
                    "name": "financial_cost_for_driver",
                    "data": "financial_cost_for_driver",
                    "className": "text-center bg-fee",
                    "width": "60px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        $(nTd).attr('data-id',row.id);
                        $(nTd).attr('data-name','司机费用');
                        $(nTd).attr('data-key','financial_cost_for_driver');
                        $(nTd).attr('data-value',parseFloat(data));
                        $(nTd).addClass('color-red');
                    },
                    render: function(data, type, row, meta) {
                        var $data = parseFloat(data);
                        if($data) return $data;
                        else return '--';
                    }
                },
                {
                    "title": "车辆费",
                    "name": "financial_cost_for_vehicle",
                    "data": "financial_cost_for_vehicle",
                    "className": "text-center bg-fee",
                    "width": "60px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        $(nTd).attr('data-id',row.id);
                        $(nTd).attr('data-name','车辆费用');
                        $(nTd).attr('data-key','financial_cost_for_vehicle');
                        $(nTd).attr('data-value',parseFloat(data));
                        $(nTd).addClass('color-red');
                    },
                    render: function(data, type, row, meta) {
                        var $data = parseFloat(data);
                        if($data) return $data;
                        else return '--';
                    }
                },
                {
                    "title": "总费用",
                    "name": "financial_expense_total",
                    "data": "financial_expense_total",
                    "className": "text-center bg-fee",
                    "width": "60px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        $(nTd).attr('data-id',row.id);
                        $(nTd).attr('data-name','总费用');
                        $(nTd).attr('data-key','financial_expense_total');
                        $(nTd).attr('data-value',parseFloat(data));
                    },
                    render: function(data, type, row, meta) {
                        var $data = parseFloat(data);
                        if($data) return $data;
                        else return '--';
                    }
                },
                {
                    "title": "订单扣款",
                    "name": "financial_deduction_total",
                    "data": "financial_deduction_total",
                    "className": "text-center bg-fee",
                    "width": "60px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        $(nTd).attr('data-id',row.id);
                        $(nTd).attr('data-name','费用');
                        $(nTd).attr('data-key','financial_deduction_total');
                        $(nTd).attr('data-value',parseFloat(data));
                    },
                    render: function(data, type, row, meta) {
                        var $data = parseFloat(data);
                        if($data) return $data;
                        else return '--';
                    }
                },
                {
                    "title": "罚款总额",
                    "name": "financial_fine_total",
                    "data": "financial_fine_total",
                    "className": "text-center bg-fee",
                    "width": "60px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        $(nTd).attr('data-id',row.id);
                        $(nTd).attr('data-name','罚款总额');
                        $(nTd).attr('data-key','financial_fine_total');
                        $(nTd).attr('data-value',parseFloat(data));
                    },
                    render: function(data, type, row, meta) {
                        var $data = parseFloat(data);
                        if($data) return $data;
                        else return '--';
                    }
                },
                {
                    "title": "利润",
                    "name": "financial_profit",
                    "data": "id",
                    "className": "text-center bg-fee _bold_",
                    "width": "60px",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        if(row.is_published != 0)
                        {
                            var $profit = parseFloat(row.freight_amount - row.financial_deduction_total - row.financial_expense_total);
                            // $(nTd).addClass('color-green');
                            $(nTd).addClass('item-modal-show--for--finance');
                            $(nTd).attr('data-type','all');
                            $(nTd).attr('data-id',row.id).attr('data-name','利润');
                            $(nTd).attr('data-key','financial_profit').attr('data-value',parseFloat($profit));
                        }
                    },
                    render: function(data, type, row, meta) {
                        var $profit = parseFloat(row.freight_amount - row.financial_deduction_total - row.financial_expense_total);
                        return parseFloat($profit.toFixed(2));
                    }
                },
                {
                    "title": "备注",
                    "data": "description",
                    "className": "text-left",
                    "width": "",
                    "orderable": false,
                    "fnCreatedCell": function (nTd, data, row, iRow, iCol) {
                        if(row.is_completed != 1)
                        {
                            $(nTd).addClass('modal-show--for--info-text-set');
                            $(nTd).attr('data-id',row.id).attr('data-name','备注');
                            $(nTd).attr('data-key','description').attr('data-value',data);
                            $(nTd).attr('data-column-name','备注');
                            $(nTd).attr('data-text-type','textarea');
                            if(data) $(nTd).attr('data-operate-type','edit');
                            else $(nTd).attr('data-operate-type','add');
                        }
                    },
                    render: function(data, type, row, meta) {
                        return data;
//                            if(data) return '<small class="btn-xs bg-yellow">查看</small>';
//                            else return '';
                    }
                },
                {
                    "title": "创建人",
                    "data": "creator_id",
                    "className": "",
                    "width": "80px",
                    "orderable": false,
                    render: function(data, type, row, meta) {
                        return row.creator == null ? '未知' : '<a target="_blank" href="/user/'+row.creator.id+'">'+row.creator.name+'</a>';
                    }
                },
                {
                    "title": "操作",
                    "data": 'id',
                    "className": "",
                    "width": "200px",
                    "orderable": false,
                    render: function(data, type, row, meta) {

                        var $html_edit = '';
                        var $html_detail = '';
                        var $html_fee = '';
                        var $html_accounting = '';
                        var $html_calculation = '';
                        var $html_operation_record = '';
                        var $html_fee_record = '';
                        var $html_marker = '';


                        $html_operation_record = '<a class="btn btn-xs bg-default modal-show--for--order--item-operation-record" data-id="'+data+'">记录</a>';
                        $html_fee_record = '<a class="btn btn-xs bg-default modal-show--for--order-fee-record" data-id="'+data+'">费用记录</a>';


                        $html_fee = '<a class="btn btn-xs modal-show--for--order--item-fee-create" data-id="'+data+'">费用</a>';
                        $html_accounting = '<a class="btn btn-xs modal-show--for--order--item-financial--accounting-set" data-id="'+data+'">手工核对</a>';

                        $html_marker = '<a class="btn btn-xs order--item--marker--summit" data-id="'+data+'">标记</a>';

                        // $html_detail = '<a class="btn btn-xs bg-primary item-modal-show--for--detail" data-id="'+data+'">详情</a>';
                        $html_detail = '<a class="btn btn-xs order--item--page--control" data-id="'+data+'" data-title="工单 '+data+'">详情</a>';


                        var $html =
                            $html_fee+
                            $html_calculation+
                            $html_accounting+
                            $html_operation_record+
                            $html_marker+
                            $html_detail+
                            '';
                        return $html;

                    }
                }
            ],
            "createdRow": function(row, data, dataIndex) {
                // row 是 tr 元素
                // data 是当前行的数据对象
                // dataIndex 是行索引
                $(row).data('id', data.id);
                $(row).data('name', 'row');
                $(row).data('key', 'row');
                $(row).data('value', data.id);
                $(row).data('title','工单 '+data.id);
                $(row).addClass('order--item--page--control--dbl');
                // 还可以设置其他属性或类
            },
            "drawCallback": function (settings) {

                console.log('order-list.datatable-query.execute');

//                    let startIndex = this.api().context[0]._iDisplayStart;//获取本页开始的条数
//                    this.api().column(1).nodes().each(function(cell, i) {
//                        cell.innerHTML =  startIndex + i + 1;
//                    });

            },
            "language": { url: '/common/dataTableI18n' },
        });

        // window.dataTableInstances[table_Id] = table;

        // return table;
    }
</script>