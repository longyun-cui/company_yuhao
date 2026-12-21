<?php
namespace App\Repositories\WL\Staff;

use App\Models\WL\Common\WL_Common_Company;
use App\Models\WL\Common\WL_Common_Department;
use App\Models\WL\Common\WL_Common_Team;
use App\Models\WL\Common\WL_Common_Staff;

use App\Models\WL\Common\WL_Common_Car;
use App\Models\WL\Common\WL_Common_Driver;

use App\Models\WL\Common\WL_Common_Client;
use App\Models\WL\Common\WL_Common_Project;
use App\Models\WL\Common\WL_Common_Order;
use App\Models\WL\Common\WL_Common_Order_Operation_Record;

use App\Models\WL\Common\WL_Common_Finance;
use App\Models\WL\Common\WL_Common_Fee;

use App\Models\WL\Common\WL_Common_Transport_Journey;
use App\Models\WL\Staff\WL_Staff_Record_Operation;
use App\Models\WL\Staff\WL_Staff_Record_Visit;

use App\Repositories\Common\CommonRepository;

use Response, Auth, Validator, DB, Exception, Cache, Blade, Carbon;
use QrCode, Excel;


class WLStaffOrderRepository {

    private $env;
    private $auth_check;
    private $me;
    private $me_admin;
    private $modelOrder;
    private $modelItem;
    private $view_blade_403;
    private $view_blade_404;


    public function __construct()
    {
        $this->view_blade_403 = env('TEMPLATE_WL_STAFF').'entrance.errors.403';
        $this->view_blade_404 = env('TEMPLATE_WL_STAFF').'entrance.errors.404';

        Blade::setEchoFormat('%s');
        Blade::setEchoFormat('e(%s)');
        Blade::setEchoFormat('nl2br(e(%s))');
    }


    // 登录情况
    public function get_me()
    {
        if(Auth::guard("wl_staff")->check())
        {
            $this->auth_check = 1;
            $this->me = Auth::guard("wl_staff")->user();
            view()->share('me',$this->me);
        }
        else $this->auth_check = 0;

        view()->share('auth_check',$this->auth_check);

        if(isMobileEquipment()) $is_mobile_equipment = 1;
        else $is_mobile_equipment = 0;
        view()->share('is_mobile_equipment',$is_mobile_equipment);
    }




    /*
     * 工单-管理 Order
     */
    // 【工单】返回-列表-数据
    public function o1__order__list__datatable_query($post_data)
    {
        $this->get_me();
        $me = $this->me;

        $query = WL_Common_Order::select('*')
            ->with([
                'creator',
                'owner'=>function($query) { $query->select('id','name'); },
                'client_er'=>function($query) { $query->select('id','name'); },
                'project_er'=>function($query) { $query->select('id','name'); },
                'car_er'=>function($query) { $query->select('id','name','car_name'); },
                'trailer_er'=>function($query) { $query->select('id','name','sub_name'); },
                'driver_er'=>function($query) { $query->select('id','driver_name','driver_phone'); },
                'copilot_er'=>function($query) { $query->select('id','driver_name','driver_phone'); }
            ]);
//            ->whereHas('fund', function ($query1) { $query1->where('totalfunds', '>=', 1000); } )
//            ->withCount([
//                'members'=>function ($query) { $query->where('usergroup','Agent2'); },
//                'fans'=>function ($query) { $query->rderwhere('usergroup','Service'); }
//            ]);

//        $me->load(['subordinate_er' => function ($query) {
//            $query->select('id');
//        }]);


        // 部门经理
        if($me->staff_type == 41)
        {
//            $subordinates = WL_Common_Staff::select('id')->where('superior_id',$me->id)->get()->pluck('id')->toArray();
//            $subordinates_subordinates = WL_Common_Staff::select('id')->whereIn('superior_id',$subordinates)->get()->pluck('id')->toArray();
//            $subordinates_list = array_merge($subordinates_subordinates,$subordinates);
//            $subordinates_list[] = $me->id;
//            $query->whereIn('creator_id',$subordinates_list);

//            $district_staff_list = WL_Common_Staff::select('id')->where('department_district_id',$me->department_district_id)->get()->pluck('id')->toArray();
//            $query->whereIn('creator_id',$district_staff_list);

            $query->where('department_district_id',$me->department_district_id);
        }
        // 客服经理
        if($me->staff_type == 81)
        {
//            $subordinates = WL_Common_Staff::select('id')->where('superior_id',$me->id)->get()->pluck('id')->toArray();
//            $subordinates_subordinates = WL_Common_Staff::select('id')->whereIn('superior_id',$subordinates)->get()->pluck('id')->toArray();
//            $subordinates_list = array_merge($subordinates_subordinates,$subordinates);
//            $subordinates_list[] = $me->id;
//            $query->whereIn('creator_id',$subordinates_list);

//            $district_staff_list = WL_Common_Staff::select('id')->where('department_district_id',$me->department_district_id)->get()->pluck('id')->toArray();
//            $query->whereIn('creator_id',$district_staff_list);

            $query->where('department_district_id',$me->department_district_id);
        }
        // 客服主管
        if($me->staff_type == 84)
        {
//            $subordinates = WL_Common_Staff::select('id')->where('superior_id',$me->id)->get()->pluck('id')->toArray();
//            $subordinates[] = $me->id;
//            $query->whereIn('creator_id',$subordinates);

//            $group_staff_list = WL_Common_Staff::select('id')->where('department_group_id',$me->department_group_id)->get()->pluck('id')->toArray();
//            $query->whereIn('creator_id',$group_staff_list);

            $query->where('department_group_id',$me->department_group_id);
        }
        // 客服
        if($me->staff_type == 88)
        {
            $query->where('creator_id', $me->id);
        }

        if(!empty($post_data['id'])) $query->where('id', $post_data['id']);
        if(!empty($post_data['title'])) $query->where('title', 'like', "%{$post_data['title']}%");
        if(!empty($post_data['description'])) $query->where('description', 'like', "%{$post_data['description']}%");
        if(!empty($post_data['keyword'])) $query->where('content', 'like', "%{$post_data['keyword']}%");
        if(!empty($post_data['remark'])) $query->where('remark', 'like', "%{$post_data['remark']}%");
        if(!empty($post_data['external_car'])) $query->where('external_car', 'like', "%{$post_data['external_car']}%");
        if(!empty($post_data['tag'])) $query->where('tag', 'like', "%{$post_data['tag']}%");

        if(!empty($post_data['assign'])) $query->where('assign_date', $post_data['assign']);
        if(!empty($post_data['assign_start'])) $query->where('assign_date', '>=', $post_data['assign_start']);
        if(!empty($post_data['assign_ended'])) $query->where('assign_date', '<=', $post_data['assign_ended']);
        if(!empty($post_data['assign_date'])) $query->where('assign_date', $post_data['assign_date']);
        if(!empty($post_data['task_date'])) $query->where('task_date', $post_data['task_date']);


//        dd($post_data['month']);
        if(!empty($post_data['month']))
        {
            if($post_data['month'] == '-1')
            {

            }
            else
            {
                $the_month  = isset($post_data['month']) ? $post_data['month'] : date('Y-m');
                $the_month_timestamp = strtotime($the_month);

                $the_month_start_date = date('Y-m-01',$the_month_timestamp); // 指定月份-开始日期
                $the_month_ended_date = date('Y-m-t',$the_month_timestamp); // 指定月份-结束日期

                $query->whereBetween('assign_date',[$the_month_start_date,$the_month_ended_date]);
            }
        }



        // 部门（单选）
        if(!empty($post_data['department']))
        {
            $department_int = intval($post_data['department']);
            if(!in_array($department_int,[-1,0]))
            {
                $query->where('department_id', $department_int);
            }
        }
        // 部门（多选）
//        if(!empty($post_data['department']))
//        {
//            if(count($post_data['department']))
//            {
//                $query->whereIn('department_id', $post_data['department']);
//            }
//        }

        // 员工
        if(!empty($post_data['staff']))
        {
            $staff_int = intval($post_data['staff']);
            if(!in_array($staff_int,[-1,0]))
            {
                $query->where('creator_id', $staff_int);
            }
        }


        // 客户
        if(isset($post_data['client']))
        {
            $client_int = intval($post_data['client']);
            if(!in_array($client_int,[-1,0]))
            {
                $query->where('client_id', $client_int);
            }
        }

        // 项目
        if(isset($post_data['project']))
        {
            $project_int = intval($post_data['project']);
            if(!in_array($project_int,[-1,0]))
            {
                $query->where('project_id', $project_int);
            }
        }

        // 车辆
        if(isset($post_data['car']))
        {
            $car_int = intval($post_data['car']);
            if(!in_array($car_int,[-1,0]))
            {
                $query->where('car_id', $car_int);
            }
        }

        // 挂
        if(isset($post_data['trailer']))
        {
            $trailer_int = intval($post_data['trailer']);
            if(!in_array($trailer_int,[-1,0]))
            {
                $query->where('trailer_id', $trailer_int);
            }
        }

        // 车辆所有人
        if(isset($post_data['car_owner_type']))
        {
            $car_owner_type_int = intval($post_data['car_owner_type']);
            if(!in_array($car_owner_type_int,[-1,0]))
            {
                $query->where('car_owner_type', $car_owner_type_int);
            }
        }

        // 车型
        if(!empty($post_data['car_type'])) $query->where('car_type', $post_data['car_type']);


        // 工单类型 []
        if(isset($post_data['item_type']))
        {
            $item_status_int = intval($post_data['item_status']);
            if(!in_array($item_status_int,[-1]))
            {
                $query->where('item_type', $item_status_int);
            }
        }


        // 审核状态
        if(!empty($post_data['inspected_status']))
        {
            $inspected_status = $post_data['inspected_status'];
            if(in_array($inspected_status,['待发布','待审核','已审核']))
            {
                if($inspected_status == '待发布')
                {
                    $query->where('is_published', 0);
                }
                else if($inspected_status == '待审核')
                {
                    $query->where('is_published', 1)->whereIn('inspected_status', [0,9]);
                }
                else if($inspected_status == '已审核')
                {
                    $query->where('inspected_status', 1);
                }
            }
        }
        // 审核结果
        if(!empty($post_data['inspected_result']))
        {
//            $inspected_result = $post_data['inspected_result'];
//            if(in_array($inspected_result,config('info.inspected_result')))
//            {
//                $query->where('inspected_result', $inspected_result);
//            }
            if(count($post_data['inspected_result']))
            {
                $query->whereIn('inspected_result', $post_data['inspected_result']);
            }
        }

        // 交付状态
        if(!empty($post_data['delivered_status']))
        {
            $delivered_status = $post_data['delivered_status'];
            if(in_array($delivered_status,['待交付','已交付','已操作','已处理']))
            {
                if($delivered_status == '待交付')
                {
                    $query->where('delivered_status', 0);
                }
                else if($delivered_status == '已交付')
                {
                    $query->where('delivered_status', 1);
                }
                else if($delivered_status == '已操作')
                {
                    $query->where('delivered_status', 1);
                }
                else if($delivered_status == '已处理')
                {
                    $query->where('delivered_status', 1);
                }
            }
        }
        // 交付结果
        if(!empty($post_data['delivered_result']))
        {
            if(count($post_data['delivered_result']))
            {
                $query->whereIn('delivered_result', $post_data['delivered_result']);
            }
        }





        $total = $query->count();

        $draw  = isset($post_data['draw'])  ? $post_data['draw']  : 1;
        $skip  = isset($post_data['start'])  ? $post_data['start']  : 0;
        $limit = isset($post_data['length']) ? $post_data['length'] : 10;
        if($limit > 100) $limit = 100;

        if(isset($post_data['order']))
        {
            $columns = $post_data['columns'];
            $order = $post_data['order'][0];
            $order_column = $order['column'];
            $order_dir = $order['dir'];

            $field = $columns[$order_column]["data"];
            $query->orderBy($field, $order_dir);
        }
        else $query->orderBy("id", "desc");

        if($limit == -1) $list = $query->skip($skip)->take(100)->get();
        else $list = $query->skip($skip)->take($limit)->get();

        foreach ($list as $k => $v)
        {
//            $list[$k]->encode_id = encode($v->id);

            if($v->creator_id == $me->id)
            {
                $list[$k]->is_me = 1;
                $v->is_me = 1;
            }
            else
            {
                $list[$k]->is_me = 0;
                $v->is_me = 0;
            }

        }
//        dd($list->toArray());

        return datatable_response($list, $draw, $total);
    }
    // 【工单】返回-列表-数据
    public function o1__order__duplicate__list__datatable_query($post_data)
    {
        $this->get_me();
        $me = $this->me;


        $duplicate_list_1 = WL_Common_Order::select('wl__common__order.*')
            ->with([
                'creator',
                'owner'=>function($query) { $query->select('id','name'); },
                'client_er'=>function($query) { $query->select('id','name'); },
                'project_er'=>function($query) { $query->select('id','name'); },
                'car_er'=>function($query) { $query->select('id','name'); },
                'trailer_er'=>function($query) { $query->select('id','name','sub_name'); },
                'driver_er'=>function($query) { $query->select('id','driver_name','driver_phone'); },
                'copilot_er'=>function($query) { $query->select('id','driver_name','driver_phone'); }
            ])
            ->join(DB::raw('(
                    SELECT car_id, assign_date
                    FROM `wl__common__order`
                    WHERE `car_owner_type` = 1 and `car_id` > 0 and `deleted_at` is null 
                    GROUP BY car_id, assign_date
                    HAVING COUNT(*) > 1
                ) as dup'), function($join) {
                $join->on('wl__common__order.car_id', '=', 'dup.car_id')
                    ->on('wl__common__order.assign_date', '=', 'dup.assign_date');
            })
            ->orderBy('assign_date')
            ->orderBy('car_id')
            ->get();

        $duplicate_list_2 = WL_Common_Order::select('wl__common__order.*')
            ->with([
                'creator',
                'owner'=>function($query) { $query->select('id','name'); },
                'client_er'=>function($query) { $query->select('id','name'); },
                'project_er'=>function($query) { $query->select('id','name'); },
                'car_er'=>function($query) { $query->select('id','name'); },
                'trailer_er'=>function($query) { $query->select('id','name','sub_name'); },
                'driver_er'=>function($query) { $query->select('id','driver_name','driver_phone'); },
                'copilot_er'=>function($query) { $query->select('id','driver_name','driver_phone'); }
            ])
            ->join(DB::raw('(
                    SELECT external_car, assign_date
                    FROM `wl__common__order`
                    WHERE `car_owner_type` = 11 and `deleted_at` is null 
                    GROUP BY external_car, assign_date
                    HAVING COUNT(*) > 1
                ) as dup'), function($join) {
                $join->on('wl__common__order.external_car', '=', 'dup.external_car')
                    ->on('wl__common__order.assign_date', '=', 'dup.assign_date');
            })
            ->orderBy('assign_date')
            ->orderBy('external_car')
            ->get();

        $duplicate_list_merged = $duplicate_list_1->merge($duplicate_list_2);


        $total = $duplicate_list_merged->count();

        $draw  = isset($post_data['draw']) ? $post_data['draw'] : 1;


        foreach ($duplicate_list_merged as $k => $v)
        {
//            $list[$k]->encode_id = encode($v->id);

            if($v->creator_id == $me->id)
            {
                $duplicate_list_merged[$k]->is_me = 1;
                $v->is_me = 1;
            }
            else
            {
                $duplicate_list_merged[$k]->is_me = 0;
                $v->is_me = 0;
            }
        }
//        dd($list->toArray());

        return datatable_response($duplicate_list_merged, $draw, $total);
    }


    // 【工单】获取 GET
    public function o1__order__item_get($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $this->get_me();
        $me = $this->me;

        // 判断用户操作权限
        if(!in_array($me->staff_type,[0,1,9,11,41,61,66,71,77,81,84,88])) return response_error([],"你没有操作权限！");

        $operate = $post_data["operate"];
        if($operate != 'item-get') return response_error([],"参数[operate]有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $item = WL_Common_Order::withTrashed()
            ->with([
                'owner'=>function($query) { $query->select('id','name'); },
                'client_er'=>function($query) { $query->select('id','name'); },
                'project_er'=>function($query) { $query->select('id','name'); },
                'car_er'=>function($query) {
                    $query->select('id','name','driver_id')
                        ->with([
                            'driver_er'=>function($query) { $query->select('id','driver_name','driver_phone','copilot_name','copilot_phone'); },
                        ]);
                    },
                'trailer_er'=>function($query) { $query->select('id','name','sub_name'); },
                'driver_er'=>function($query) { $query->select('id','driver_name','driver_phone','copilot_name','copilot_phone'); },
                'copilot_er'=>function($query) { $query->select('id','driver_name','driver_phone','copilot_name','copilot_phone'); },
            ])
            ->find($id);
        if(!$item) return response_error([],"不存在警告，请刷新页面重试！");

        return response_success($item,"");
    }
    // 【工单】保存 SAVE
    public function o1__order__item_save($post_data)
    {
//        dd($post_data);
        $messages = [
            'operate.required' => 'operate.required.',
            'project_id.required' => '请选择项目！',
            'project_id.numeric' => '选择项目参数有误！',
            'project_id.min' => '请选择项目！',
            'transport_departure_place.required' => '请输入出发地！',
            'transport_destination_place.required' => '请输入目的地！',
//            'description.required' => '请输入备注！',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'project_id' => 'required|numeric|min:1',
            'transport_departure_place' => 'required',
            'transport_destination_place' => 'required',
//            'description' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }


        $operate = $post_data["operate"];
        $operate_type = $operate["type"];
        $operate_id = $operate['id'];



        $this->get_me();
        $me = $this->me;

        // 判断用户操作权限
        if(!in_array($me->staff_type,[0,1,9,11,81,84,88])) return response_error([],"你没有操作权限！");

        $me->load(['department_er','team_er']);


        if($operate_type == 'create') // 添加 ( $id==0，添加一个新用户 )
        {
            $mine = new WL_Common_Order;
            $post_data["active"] = 1;
            $post_data["creator_id"] = $me->id;
        }
        else if($operate_type == 'edit') // 编辑
        {
            $mine = WL_Common_Order::find($operate_id);
            if(!$mine) return response_error([],"该工单不存在，刷新页面重试！");

            if(in_array($me->staff_type,[84,88]) && $mine->creator_id != $me->id) return response_error([],"该【工单】不是你的，你不能操作！");

        }
        else return response_error([],"参数有误！");

//        $post_data['is_repeat'] = $is_repeat;

        // 判断【客户】是否存在
        if(!empty($post_data['client_id']))
        {
            $client = WL_Common_Client::find($post_data['client_id']);
            if(!$client) return response_error([],"选择【客户】不存在，刷新页面重试！");
        }
        // 判断【项目】是否存在
        if(!empty($post_data['project_id']))
        {
            $project = WL_Common_Project::find($post_data['project_id']);
            if(!$project) return response_error([],"选择【项目】不存在，刷新页面重试！");
        }
        // 判断【车辆】是否存在
        if(!empty($post_data['car_id']))
        {
            $car = WL_Common_Car::find($post_data['car_id']);
            if(!$car) return response_error([],"选择【车】不存在，刷新页面重试！");
        }
        // 判断【车挂】是否存在
        if(!empty($post_data['trailer_id']))
        {
            $trailer = WL_Common_Car::find($post_data['trailer_id']);
            if(!$trailer) return response_error([],"选择【挂】不存在，刷新页面重试！");
        }
        // 判断【主驾】是否存在
        if(!empty($post_data['driver_id']))
        {
            $driver = WL_Common_Driver::find($post_data['driver_id']);
            if(!$driver) return response_error([],"选择【主驾】不存在，刷新页面重试！");
        }
        // 判断【副驾】是否存在
        if(!empty($post_data['copilot_id']))
        {
            $copilot = WL_Common_Driver::find($post_data['copilot_id']);
            if(!$copilot) return response_error([],"选择【副驾】不存在，刷新页面重试！");
        }


        $car_owner_type = $post_data['car_owner_type'];

        if($operate_type == 'create') // 添加 ( $id==0，添加一个新用户 )
        {
            if($car_owner_type == 1)
            {
                $repeated = WL_Common_Order::select('*')
//                    ->where('project_id',$post_data['project_id'])
                    ->where('car_id',$post_data['car_id'])
                    ->where('assign_date',$post_data['assign_date'])
                    ->first();
                if($repeated) return response_error([],"该订单已存在！！");
            }
            else if($car_owner_type == 9)
            {
                $repeated = WL_Common_Order::select('*')
//                    ->where('project_id',$post_data['project_id'])
                    ->where('car_id',$post_data['car_id'])
                    ->where('assign_date',$post_data['assign_date'])
                    ->first();
                if($repeated) return response_error([],"该订单已存在！！");
            }
            else if($car_owner_type == 11)
            {
                $repeated = WL_Common_Order::select('*')
//                    ->where('project_id',$post_data['project_id'])
                    ->where('external_car',$post_data['external_car'])
                    ->where('assign_date',$post_data['assign_date'])
                    ->first();
                if($repeated) return response_error([],"该订单已存在！！");
            }
        }

        $assigned = 0;
        $msg = '';
        if($car_owner_type == 1)
        {
            $assigned = WL_Common_Order::select('*')
                ->where('car_id',$post_data['car_id'])
                ->where('assign_date',$post_data['assign_date'])
                ->when(($operate_type == 'edit'), function ($query) use ($operate_id) {
                    return $query->where('id', '!=', $operate_id);
                })
                ->get();
            if(count($assigned) > 0)
            {
                $msg = '该车辆【'.$car->name.'】【'.$post_data['assign_date'].'】已安排任务！';
            }
        }
        else if($car_owner_type == 9)
        {
            $assigned = WL_Common_Order::select('*')
                ->where('car_id',$post_data['car_id'])
                ->where('assign_date',$post_data['assign_date'])
                ->when(($operate_type == 'edit'), function ($query) use ($operate_id) {
                    return $query->where('id', '!=', $operate_id);
                })
                ->get();
            if(count($assigned) > 0)
            {
                $msg = '该车辆【'.$car->name.'】【'.$post_data['assign_date'].'】已安排任务！';
            }
        }
        else if($car_owner_type == 11)
        {
            $assigned = WL_Common_Order::select('*')
                ->where('external_car',$post_data['external_car'])
                ->where('assign_date',$post_data['assign_date'])
                ->when(($operate_type == 'edit'), function ($query) use ($operate_id) {
                    return $query->where('id', '!=', $operate_id);
                })
                ->get();
            if(count($assigned) > 0)
            {
                $msg = '该【外请】车辆【'.$post_data['external_car'].'】【'.$post_data['assign_date'].'】已安排任务，！';
            }
        }


        if($post_data['car_owner_type'] == 1 || $post_data['car_owner_type'] == 9)
        {
            if(!empty($driver))
            {
                $post_data['driver_name'] = $driver->driver_name;
                $post_data['driver_phone'] = $driver->driver_phone;
            }
            if(!empty($copilot))
            {
                $post_data['copilot_name'] = $copilot->driver_name;
                $post_data['copilot_phone'] = $copilot->driver_phone;
            }
        }
        else
        {
            $post_data['driver_id'] = 0;
            $post_data['copilot_id'] = 0;

        }


        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            if(!empty($post_data['custom']))
            {
                $post_data['custom'] = json_encode($post_data['custom']);
            }

            // 指派日期
//            if(!empty($post_data['assign_time']))
//            {
//                $post_data['assign_time'] = strtotime($post_data['assign_time']);
//            }
//            else $post_data['assign_time'] = 0;



            $mine_data = $post_data;
            unset($mine_data['operate']);
            if($car_owner_type == 1)
            {
                $mine_data['external_car_price'] = 0;
                $mine_data['external_car'] = null;
                $mine_data['external_trailer'] = null;
            }
            else if($car_owner_type == 9)
            {
                $mine_data['external_car_price'] = 0;
                $mine_data['external_car'] = null;
                $mine_data['external_trailer'] = null;
            }
            else if($car_owner_type == 11)
            {
                $mine_data['car_id'] = 0;
                $mine_data['trailer_id'] = 0;
                $mine_data['driver_id'] = 0;
            }

            $mine_data['company_id'] = $me->company_id;
            $mine_data['department_id'] = $me->department_id;
            $mine_data['team_id'] = $me->team_id;

            if(!empty($project))
            {
                $mine_data['client_id'] = $project->client_id;
                $mine_data['settlement_period'] = $project->settlement_period;
            }

            $transport_time_limitation = $post_data["transport_time_limitation"];
            $mine_data["transport_time_limitation"] = !empty($transport_time_limitation) ? ($transport_time_limitation * 60) : 0;



            $bool = $mine->fill($mine_data)->save();
            if($bool)
            {
//                if(!empty($post_data['circle_id']))
//                {
//                    $circle_data['order_id'] = $mine->id;
//                    $circle_data['creator_id'] = $me->id;
//                    $circle->pivot_order_list()->attach($circle_data);  //
////                    $circle->pivot_order_list()->syncWithoutDetaching($circle_data);  //
//                }
            }
            else throw new Exception("WL_Common_Order--insert--fail");

            DB::commit();
            return response_success(['order'=>$mine,'id'=>$mine->id],'操作成功！');
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }


    // 【车辆】导入-数据
    public function o1__order__import__save($post_data)
    {
//        $messages = [
//            'operate.required' => 'operate.required',
//            'car_id.required' => '请选择车辆！',
//        ];
//        $v = Validator::make($post_data, [
//            'operate' => 'required',
//            'car_id' => 'required',
//        ], $messages);
//        if ($v->fails())
//        {
//            $messages = $v->errors();
//            return response_error([],$messages->first());
//        }

        $this->get_me();
        $me = $this->me;

        if(!in_array($me->staff_position,[0,1,9])) return response_error([],"你没有操作权限！");


        // 附件
        if(!empty($post_data["upload-file--by-excel"]))
        {

//            $result = upload_storage($post_data["attachment"]);
//            $result = upload_storage($post_data["attachment"], null, null, 'assign');
            $result = upload_file_storage($post_data["excel-file"],null,'wl/unique/attachment','');
            if($result["result"])
            {
//                $mine->attachment_name = $result["name"];
//                $mine->attachment_src = $result["local"];
//                $mine->save();
            }
            else throw new Exception("file--upload--fail");
        }

        $upload_file = storage_resource_path($result["local"]);

        $data = Excel::load($upload_file, function($reader) {

//            $reader->takeColumns(50);
            $reader->limitColumns(50);

//            $reader->takeRows(100);
            $reader->limitRows(1000);

//            $reader->ignoreEmpty();

//            $data = $reader->all();
//            $data = $reader->toArray();

        })->get();
        $data = $data->toArray();


        $order_data = [];

        foreach($data as $key => $value)
        {
            $temp_date = [];
            $temp_date['id'] = $key;

            $car_owner_type_trim = trim($value['car_owner_type_name']);
            if(!in_array($car_owner_type_trim,['自有','空单','外配','外请'])) continue;
            else
            {
                $temp_date = $value;

                if($car_owner_type_trim == '自有') $car_owner_type = 1;
                else if($car_owner_type_trim == '空单') $car_owner_type = 11;
                else if($car_owner_type_trim == '外配') $car_owner_type = 41;
                else if($car_owner_type_trim == '外请') $car_owner_type = 61;
                else $car_owner_type = 0;
                $temp_date['car_owner_type'] = $car_owner_type;
            }

            // 派车日期
            $assign_date = trim($value['assign_date']);
            $assign_timestamp = strtotime($assign_date);
            if(strtotime(date('Y-m-d', $assign_timestamp)) === $assign_timestamp) $temp_date['assign_time'] = $assign_timestamp;
            else continue;

            // 客户-使用ID
//            $client = trim($value['client']);
//            $temp_date['client_id'] = (!empty($client) && (floor($client) == $client) && $client >= 0) ? $client : 0;
            // 客户-使用名称
            $client_username = trim($value['client']);
            $client = YH_Client::where('username',$client_username)->first();
            if($client) $temp_date['client_id'] = $client->id;
            else $temp_date['client_id'] = 0;

            // 环线-使用ID
//            $circle = trim($value['circle']);
//            $temp_date['circle_id'] = (!empty($circle) && (floor($circle) == $circle) && $circle >= 0) ? $circle : 0;
            // 环线-使用名称
            $circle_title = trim($value['circle']);
            $circle = YH_Circle::where('title',$circle_title)->first();
            if($circle) $temp_date['circle_id'] = $circle->id;
            else $temp_date['circle_id'] = 0;

            // 路线类型
            $route_type_trim = trim($value['route_type_name']);
            if(!in_array($route_type_trim,['固定','临时'])) $temp_date['route_type'] = 0;
            else
            {
                if($route_type_trim == '固定') $route_type = 1;
                else if($route_type_trim == '临时') $route_type = 11;
                else $route_type = 0;
                $temp_date['route_type'] = $route_type;
            }

            // 固定路线-使用ID
//            $route = trim($value['route']);
//            $temp_date['route_id'] = (!empty($route) && (floor($route) == $route) && $route >= 0) ? $route : 0;
            // 固定路线-使用名称
            $route_title = trim($value['route']);
            $route = YH_Route::where('title',$route_title)->first();
            if($route)
            {
                $temp_date['route_id'] = $route->id;
                $temp_date['amount'] = $route->amount_with_cash;
                $temp_date['departure_place'] = $route->departure_place;
                $temp_date['stopover_place'] = $route->stopover_place;
                $temp_date['destination_place'] = $route->destination_place;
                $temp_date['travel_distance'] = $route->travel_distance;
                $temp_date['time_limitation_prescribed'] = $route->time_limitation_prescribed;
            }
            else $temp_date['route_id'] = 0;

            // 车辆-使用ID
//            $car = trim($value['car']);
//            $temp_date['car_id'] = (!empty($car) && (floor($car) == $car) && $car >= 0) ? $car : 0;
            // 驾驶员-使用名称
            $car_name = trim($value['car']);
            $car = YH_Car::where('name',$car_name)->first();
            if($car) $temp_date['car_id'] = $car->id;
            else $temp_date['car_id'] = 0;

            // 车挂-使用ID
//            $trailer = trim($value['trailer']);
//            $temp_date['trailer_id'] = (!empty($trailer) && (floor($trailer) == $trailer) && $trailer >= 0) ? $trailer : 0;
            // 车挂-使用名称
            $trailer_name = trim($value['trailer']);
            $trailer = YH_Car::where('name',$trailer_name)->first();
            if($trailer) $temp_date['trailer_id'] = $trailer->id;
            else $temp_date['trailer_id'] = 0;

            // 驾驶员-使用ID
//            $driver = trim($value['driver']);
//            $temp_date['driver_id'] = (!empty($driver) && (floor($driver) == $driver) && $driver >= 0) ? $driver : 0;
            // 驾驶员-使用名称
            $driver_name = trim($value['driver']);
            $driver = YH_Driver::where('driver_name',$driver_name)->first();
            if($driver)
            {
                $temp_date['driver_id'] = $driver->id;
                $temp_date['driver_name'] = $driver->driver_name;
                $temp_date['driver_phone'] = $driver->driver_phone;
                $temp_date['copilot_name'] = $driver->sub_driver_name;
                $temp_date['copilot_phone'] = $driver->sub_driver_phone;
            }
            else $temp_date['driver_id'] = 0;

            // 包油定价-使用ID
//            $pricing = trim($value['pricing']);
//            $temp_date['pricing_id'] = (!empty($pricing) && (floor($pricing) == $pricing) && $pricing >= 0) ? $pricing : 0;
            // 驾驶员-使用名称
            $pricing_title = trim($value['pricing']);
            $pricing = YH_Pricing::where('title',$pricing_title)->first();
            if($pricing) $temp_date['pricing_id'] = $pricing->id;
            else $temp_date['pricing_id'] = 0;

            // 里程
            $temp_date['travel_distance'] = floatval($value['travel_distance']);

            // 时效
            $temp_date['time_limitation_prescribed'] = floatval($value['time_limitation_prescribed']);

            // 运价
            // 运价
            $temp_date['amount'] = floatval($value['amount']);

            // 油卡
            $temp_date['oil_card_amount'] = floatval($value['oil_card_amount']);

            // 定金
            $temp_date['deposit'] = floatval($value['deposit']);

            // 请车价
            $temp_date['outside_car_price'] = floatval($value['outside_car_price']);

            // 管理费
            $temp_date['administrative_fee'] = floatval($value['administrative_fee']);

            // 信息费
            $temp_date['information_fee'] = floatval($value['information_fee']);

            // 客户管理费
            $temp_date['customer_management_fee'] = floatval($value['customer_management_fee']);

            // ETC费用
            $temp_date['ETC_price'] = floatval($value['etc_price']);


            // 万金油(升)
            $temp_date['oil_amount'] = floatval($value['oil_amount']);

            // 油价(元)
            $temp_date['oil_unit_price'] = floatval($value['oil_unit_price']);

            // GPS
            $temp_date['GPS'] = trim($value['gps']);


            // 空单-固定路线  [string]
            $empty_route_title = trim($value['empty_route_title']);
            $empty_route = YH_Route::where('title',$empty_route_title)->first();
            if($empty_route)
            {
                $temp_date['empty_route_id'] = $empty_route->id;
            }
            else $temp_date['empty_route_id'] = 0;

            // 空单-临时路线  [string]
            $temp_date['empty_route_temporary'] = trim($value['empty_route_temporary']);

            // 空单-里程
            $temp_date['empty_distance'] = floatval($value['empty_distance']);

            // 空单-包油-单价(元)  [float]
            $temp_date['empty_oil_price'] = floatval($value['empty_oil_price']);

            // 空单-包油-金额(元)
            $temp_date['empty_oil_amount'] = floatval($value['empty_oil_amount']);

            // 空单-加油方式  [string]
            $temp_date['empty_refueling_pay_type'] = trim($value['empty_refueling_pay_type']);

            // 空单-加油金额
            $temp_date['empty_refueling_charge'] = floatval($value['empty_refueling_charge']);

            // 空单-过路费-现金
            $temp_date['empty_toll_cash'] = floatval($value['empty_toll_cash']);

            // 空单-过路费-ETC
            $temp_date['empty_toll_ETC'] = floatval($value['empty_toll_etc']);




            // 是否需要回单
            $receipt_need_trim = trim($value['receipt_need_name']);
            if(!in_array($receipt_need_trim,['是','否']))  $temp_date['receipt_need'] = 0;
            else
            {
                if($receipt_need_trim == '固定') $receipt_need = 1;
                else if($receipt_need_trim == '临时') $receipt_need = 0;
                else $receipt_need = 0;
                $temp_date['receipt_need'] = $receipt_need;
            }

            $order_data[] = $temp_date;
        }


        // 启动数据库事务
        DB::beginTransaction();
        try
        {

            foreach($order_data as $key => $value)
            {
                $order = new YH_Order;

                $order->create_type = 9;
                $order->creator_id = $me->id;
                $order->assign_time = $value['assign_time'];  // 需求类型
                $order->car_owner_type = $value['car_owner_type'];  // 需求类型
                $order->client_id = $value['client_id'];  // 客户
                $order->circle_id = $value['circle_id'];  // 环线
                $order->route_type = $value['route_type'];  // 线路类型
                $order->route_id = $value['route_id'];  // 固定线路
                $order->route_temporary = $value['route_temporary'];  // 临时线路
                $order->departure_place = $value['departure_place'];  // 出发地
                $order->stopover_place = $value['stopover_place'];  // 经停地
                $order->destination_place = $value['destination_place'];  // 目的地
                $order->travel_distance = $value['travel_distance'];  // 里程
                $order->time_limitation_prescribed = $value['time_limitation_prescribed'];  // 时效
                $order->amount = $value['amount'];  // 运费
                $order->oil_card_amount = $value['oil_card_amount'];  // 油卡
                $order->deposit = $value['deposit'];  // 定金
                $order->outside_car_price = $value['outside_car_price'];  // 请车价
                $order->administrative_fee = $value['administrative_fee'];  // 管理费
                $order->information_fee = $value['information_fee'];  // 信息费
                $order->customer_management_fee = $value['customer_management_fee'];  // 客户管理费
                $order->ETC_price = $value['ETC_price'];  // ETC费用
                $order->oil_amount = $value['oil_amount'];  // 万金油(升)
                $order->oil_unit_price = $value['oil_unit_price'];  // 油价(元)
                $order->pricing_id = $value['pricing_id'];  // 包油定价
                $order->car_id = $value['car_id'];  // 车辆
                $order->trailer_id = $value['trailer_id'];  // 车挂
                $order->outside_car = $value['outside_car'];  // 外部车车牌
                $order->outside_trailer = $value['outside_trailer'];  // 外部车挂
                $order->driver_id = $value['driver_id'];  // 驾驶员
                $order->driver_name = $value['driver_name'];  // 主驾姓名
                $order->driver_phone = $value['driver_phone'];  // 主驾电话
                $order->copilot_name = $value['copilot_name'];  // 副驾姓名
                $order->copilot_phone = $value['copilot_phone'];  // 副驾电话
                $order->receipt_need = $value['receipt_need'];  // 是否需要回单
                $order->receipt_address = $value['receipt_address'];  // 回单地址
                $order->GPS = $value['GPS'];  // GPS
                $order->order_number = $value['order_number'];  // 单号
                $order->payee_name = $value['payee_name'];  // 收款人
                $order->arrange_people = $value['arrange_people'];  // 安排人
                $order->car_supply = $value['car_supply'];  // 车货源
                $order->remark = $value['remark'];  // 备注
//                $order->description = $value['description'];  // 备注

                $order->empty_route_id = $value['empty_route_id'];  // 空单-固定路线
                $order->empty_route_temporary = $value['empty_route_temporary'];  // 空单-临时路线
                $order->empty_distance = $value['empty_distance'];  // 空单-里程
                $order->empty_oil_price = $value['empty_oil_price'];  // 空单-包油-单价(元)
                $order->empty_oil_amount = $value['empty_oil_amount'];  // 空单-包油-金额(元)
                $order->empty_refueling_pay_type = $value['empty_refueling_pay_type'];  // 空单-加油金额
                $order->empty_refueling_charge = $value['empty_refueling_charge'];  // 空单-加油金额
                $order->empty_toll_cash = $value['empty_toll_cash'];  // 空单-过路费-现金
                $order->empty_toll_ETC = $value['empty_toll_ETC'];  // 空单-过路费-ETC


                $bool = $order->save();
                if(!$bool) throw new Exception("insert--order--fail");
            }

            DB::commit();
            return response_success(['count'=>count($order_data)]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }


    // 【工单】字段 修改
    public function o1__order__item_field_set($post_data)
    {
        $messages = [
            'operate-category.required' => 'operate-category.required.',
            'operate-type.required' => 'operate-type.required.',
            'item-id.required' => 'item-id.required.',
            'column-type.required' => 'column-type.required.',
            'column-key.required' => 'column-key.required.',
        ];
        $v = Validator::make($post_data, [
            'operate-category' => 'required',
            'operate-type' => 'required',
            'item-id' => 'required',
            'column-type' => 'required',
            'column-key' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate_category = $post_data["operate-category"];
        if($operate_category != 'field-set') return response_error([],"参数[operate]有误！");
        $id = $post_data["item-id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $this->get_me();
        $me = $this->me;

        // 判断用户操作权限
//        if($item->owner_id != $me->id) return response_error([],"该内容不是你的，你不能操作！");


        $item = DK_Order::withTrashed()->find($id);
        if(!$item) return response_error([],"该【工单】不存在，刷新页面重试！");

        // 判断对象是否合法
        if(in_array($me->user_type,[84,88]) && $item->creator_id != $me->id) return response_error([],"该【工单】不是你的，你不能操作！");


        $operate_type = $post_data["operate-type"];

        $column_type = $post_data["column-type"];

        $column_key = $post_data["column-key"];
        $column_key2 = $post_data["column-key2"];

        $column_text_value = $post_data["field-set-text-value"];
        $column_textarea_value = $post_data["field-set-textarea-value"];
        $column_datetime_value = $post_data["field-set-datetime-value"];
        $column_date_value = $post_data["field-set-date-value"];
        $column_select_value = isset($post_data['field-set-select-value']) ? $post_data['field-set-select-value'] : '';
        $column_select_value2 = isset($post_data['field-set-select-value2']) ? $post_data['field-set-select-value2'] : '';
        $column_radio_value  = isset($post_data['field-set-radio-value']) ? $post_data['field-set-radio-value'] : '';

        if($column_type == 'text') $column_value = $column_text_value;
        else if($column_type == 'textarea') $column_value = $column_textarea_value;
        else if($column_type == 'radio')
        {
            $column_value = $column_radio_value;
        }
        else if($column_type == 'select') $column_value = $column_select_value;
        else if($column_type == 'select2') $column_value = $column_select_value;
        else if($column_type == 'datetime') $column_value = $column_datetime_value;
        else if($column_type == 'datetime_timestamp') $column_value = strtotime($column_datetime_value);
        else if($column_type == 'date') $column_value = $column_date_value;
        else if($column_type == 'date_timestamp') $column_value = strtotime($column_date_value);
        else $column_value = '';

        $before = $item->$column_key;
        $after = $column_value;
//        dd((string)$before.'-'.(string)$after.'-'.strlen($before));

        if($column_type == "radio")
        {
            $after = $column_value;
        }

        if($before == $after)
        {
            if($column_key == "client_phone")
            {
                return response_error([],"没有修改1！");
            }
            else if($column_key == "location_city")
            {
                if($item->$column_key2 == $column_select_value2) return response_error([],"没有修改2！");
            }
            else
            {
                return response_error([],"没有修改3！");
            }
        }

        $return['value'] = $column_value;
        $return['text'] = $column_value;


        if($column_key == "client_phone")
        {
            if(!in_array($me->user_type,[0,1,11,61,66,71,77,84,88])) return response_error([],"你没有操作权限！");
        }
        else if($column_key == "inspected_description")
        {
            if(!in_array($me->user_type,[0,1,11,61,66,71,77])) return response_error([],"你没有操作权限！");
        }
        else
        {
            if(!in_array($me->user_type,[0,1,11,61,66,71,77,84,88])) return response_error([],"你没有操作权限！");
        }

        if(in_array($column_key,['client_id','project_id']))
        {
            if(in_array($column_value,[-1,0,'-1','0'])) return response_error([],"选择有误！");
        }



        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $is_repeat = 0;
            if($column_key == "client_phone")
            {
                $project_id = $item->project_id;
                $client_phone = $item->client_phone;
                $column_value = (int)$column_value;

                $is_repeat = DK_Order::where(['project_id'=>$project_id,'client_phone'=>(int)$column_value])
                    ->where('id','<>',$id)->where('is_published','>',0)->count("*");
                if($is_repeat == 0)
                {
                    $is_repeat = DK_Pivot_Client_Delivery::where(['project_id'=>$project_id,'client_phone'=>(int)$column_value])->count("*");
                }
                $item->is_repeat = $is_repeat;
            }
            else if($column_key == "project_id")
            {
                if(in_array($column_value,[-1,0,'-1','0']))
                {
                }
                else
                {
                    $project = DK_Project::withTrashed()->find($column_value);
                    if(!$project) throw new Exception("该【项目】不存在，刷新页面重试！");

                    $project_id = $item->project_id;
                    $client_phone = $item->client_phone;

                    $is_repeat = DK_Order::where(['project_id'=>$column_value,'client_phone'=>(int)$client_phone])
                        ->where('id','<>',$id)->where('is_published','>',0)->count("*");
                    if($is_repeat == 0)
                    {
                        $is_repeat = DK_Pivot_Client_Delivery::where(['project_id'=>$column_value,'client_phone'=>(int)$client_phone])->count("*");
                    }
                    $item->is_repeat = $is_repeat;

                    $return['text'] = $project->name;
                }
            }
            else if($column_key == "location_city")
            {
                $before = $item->location_city.' - '.$item->location_district;

                $column_value2 = $column_select_value2;
                $item->$column_key2 = $column_value2;

                $after = $column_value.' - '.$column_value2;
                $return['value2'] = $column_value2;
                $return['text'] = $after;
            }

            $item->$column_key = $column_value;
            $bool = $item->save();
            if(!$bool) throw new Exception("DK_Order--update--fail");
            else
            {

                $return['item'] = $item;

                // 需要记录(已发布 || 他人修改)
                if($me->id == $item->creator_id && $item->is_published == 0 && false)
                {
                }
                else
                {
                    $record = new DK_Record;

                    $record_data["ip"] = Get_IP();
                    $record_data["record_object"] = 21;
                    $record_data["record_category"] = 11;
                    $record_data["record_type"] = 1;
                    $record_data["creator_id"] = $me->id;
                    $record_data["order_id"] = $id;
                    $record_data["operate_object"] = 71;
                    $record_data["operate_category"] = 1;

                    if($operate_type == "add") $record_data["operate_type"] = 1;
                    else if($operate_type == "edit") $record_data["operate_type"] = 11;

                    $record_data["column_type"] = $column_type;
                    $record_data["column_name"] = $column_key;
                    $record_data["before"] = $before;
                    $record_data["after"] = $after;

                    if(in_array($column_key,['client_id','project_id']))
                    {
                        $record_data["before_id"] = $before;
                        $record_data["after_id"] = $column_value;
                    }


                    if($column_key == 'client_id')
                    {
                        $record_data["before_client_id"] = $before;
                        $record_data["after_client_id"] = $column_value;
                    }
                    else if($column_key == 'project_id')
                    {
                        $record_data["before_project_id"] = $before;
                        $record_data["after_project_id"] = $column_value;
                    }

                    $bool_1 = $record->fill($record_data)->save();
                    if($bool_1)
                    {
                    }
                    else throw new Exception("DK_Record--insert--fail");
                }
            }

            DB::commit();
            return response_success(['data'=>$return]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }





    // 【工单】删除
    public function o1__order__item_delete($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }


        $operate = $post_data["operate"];
        if($operate != 'order--item-delete') return response_error([],"参数【operate】有误！");
        $item_id = $post_data["item_id"];
        if(intval($item_id) !== 0 && !$item_id) return response_error([],"参数[ID]有误！");

        $this->get_me();
        $me = $this->me;

        // 判断用户操作权限
        if(!in_array($me->user_type,[0,1,9,11])) return response_error([],"你没有操作权限！");

        // 判断对象是否合法
        $mine = WL_Common_Order::withTrashed()->find($item_id);
        if(!$mine) return response_error([],"该【工单】不存在，刷新页面重试！");


        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $mine->timestamps = false;
            $bool = $mine->delete();  // 普通删除
            if(!$bool) throw new Exception("WL_Common_Order--delete--fail");

            DB::commit();
            return response_success([]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    // 【工单】恢复
    public function o1__order__item_restore($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'operate.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order--item-restore') return response_error([],"参数【operate】有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $this->get_me();
        $me = $this->me;

        // 判断用户操作权限
        if(!in_array($me->user_type,[0,1,9,11,19])) return response_error([],"你没有操作权限！");

        // 判断对象是否合法
        $mine = WL_Common_Order::withTrashed()->find($id);
        if(!$mine) return response_error([],"该【工单】不存在，刷新页面重试！");

        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $mine->timestamps = false;
            $bool = $mine->restore();
            if(!$bool) throw new Exception("WL_Common_Order--restore--fail");

            DB::commit();
            return response_success([]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    // 【工单】彻底删除
    public function o1__order__item_delete_permanently($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $operate = $post_data["operate"];
        if($operate != 'order--item-delete-permanently') return response_error([],"参数【operate】有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $this->get_me();
        $me = $this->me;

        // 判断用户操作权限
        if(!in_array($me->user_type,[0,1,9,11,19])) return response_error([],"你没有操作权限！");

        // 判断对象是否合法
        $mine = WL_Common_Order::withTrashed()->find($id);
        if(!$mine) return response_error([],"该【工单】不存在，刷新页面重试！");

        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $mine_copy = $mine;
            $bool = $mine->forceDelete();
            if(!$bool) throw new Exception("WL_Common_Order--delete--fail");

            DB::commit();
            return response_success([]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }


    // 【工单】启用
    public function o1__order__item_enable($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }


        $operate = $post_data["operate"];
        if($operate != 'order--item-enable') return response_error([],"参数【operate】有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $this->get_me();
        $me = $this->me;

        // 判断用户操作权限
        if(!in_array($me->user_type,[0,1,9,11])) return response_error([],"你没有操作权限！");

        // 判断对象是否合法
        $mine = WL_Common_Order::find($id);
        if(!$mine) return response_error([],"该【工单】不存在，刷新页面重试！");
//        if($mine->client_id != $me->client_id) return response_error([],"归属错误，刷新页面重试！");


        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $mine->item_status = 1;
            $mine->timestamps = false;
            $bool = $mine->save();
            if(!$bool) throw new Exception("WL_Common_Order--update--fail");

            DB::commit();
            return response_success([]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    // 【工单】禁用
    public function o1__order__item_disable($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }


        $operate = $post_data["operate"];
        if($operate != 'order--item-disable') return response_error([],"参数【operate】有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $this->get_me();
        $me = $this->me;

        // 判断用户操作权限
        if(!in_array($me->user_type,[0,1,9,11])) return response_error([],"你没有操作权限！");

        // 判断对象是否合法
        $mine = WL_Common_Order::find($id);
        if(!$mine) return response_error([],"该【工单】不存在，刷新页面重试！");
//        if($mine->client_id != $me->client_id) return response_error([],"归属错误，刷新页面重试！");


        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $mine->item_status = 9;
            $mine->timestamps = false;
            $bool = $mine->save();
            if(!$bool) throw new Exception("WL_Common_Order--update--fail");

            DB::commit();
            return response_success([]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }


    // 【工单】发布
    public function o1__order__item_publish($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }


        $operate = $post_data["operate"];
        if($operate != 'order--item-publish') return response_error([],"参数【operate】有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $this->get_me();
        $me = $this->me;

        // 判断用户操作权限
        if(!in_array($me->user_type,[0,1,9,11])) return response_error([],"你没有操作权限！");

        // 判断对象是否合法
        $mine = WL_Common_Order::find($id);
        if(!$mine) return response_error([],"该【工单】不存在，刷新页面重试！");
        if(in_array($me->user_type,[88]) && $mine->creator_id != $me->id) return response_error([],"该内容不是你的，你不能操作！");
        if($mine->is_published != 0)
        {
            return response_error([],"该【工单】已经发布过了，不要重复发布，刷新页面看下！");
        }


        $datetime = date('Y-m-d H:i:s');
        $date = date("Y-m-d");
        $time = time();


        $operation_record_data = [];

        $record_data["operate_category"] = 1;
        $record_data["operate_type"] = 11;
        $record_data["client_id"] = $mine->client_id;
        $record_data["project_id"] = $mine->project_id;
        $record_data["order_id"] = $id;
        $record_data["creator_id"] = $me->id;
        $record_data["team_id"] = $me->team_id;
        $record_data["department_id"] = $me->department_id;
        $record_data["company_id"] = $me->company_id;
//        $record_data["custom_date"] = $fee_data["fee_datetime"];
//        $record_data["custom_datetime"] = $fee_data["fee_datetime"];

        $operation = [];
        $operation['operation'] = 'item.publish';
        $operation['field'] = 'is_published';
        $operation['title'] = '操作';
        $operation['before'] = '';
        $operation['after'] = '发布';
        $operation_record_data[] = $operation;

        $record_data["content"] = json_encode($operation_record_data);



        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $mine->is_published = 1;
            $mine->published_at = time();
            $mine->published_date = $date;
            $bool = $mine->save();
            if(!$bool) throw new Exception("WL_Common_Order--update--fail");
            else
            {
                $order_operation_record = new WL_Common_Order_Operation_Record;
                $bool_op = $order_operation_record->fill($record_data)->save();
                if($bool_op)
                {
                    $mine->last_operation_datetime = $datetime;
                    $mine->last_operation_date = $datetime;
                    $bool_order = $mine->save();
                    if(!$bool_order) throw new Exception("WL_Common_Order--update--fail");
                }
                else throw new Exception("WL_Common_Order_Operation_Record--insert--fail");
            }

            DB::commit();

            return response_success([],"发布成功!");
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }

    // 【工单】标记
    public function o1__order__item_marker__save($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'item_id.required' => 'item_id.required.',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'item_id' => 'required',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }


        $operate = $post_data["operate"];
        if($operate != 'order--item-marker') return response_error([],"参数【operate】有误！");
        $id = $post_data["item_id"];
        if(intval($id) !== 0 && !$id) return response_error([],"参数[ID]有误！");

        $this->get_me();
        $me = $this->me;

        // 判断用户操作权限
        if(!in_array($me->user_type,[0,1,9,11])) return response_error([],"你没有操作权限！");

        // 判断对象是否合法
        $mine = WL_Common_Order::find($id);
        if(!$mine) return response_error([],"该【工单】不存在，刷新页面重试！");
        if(in_array($me->user_type,[88]) && $mine->creator_id != $me->id) return response_error([],"该内容不是你的，你不能操作！");

        $marker = $post_data["marker_result"];

        $datetime = date('Y-m-d H:i:s');
        $date = date("Y-m-d");
        $time = time();


        $operation_record_data = [];

        $record_data["operate_category"] = 1;
        $record_data["operate_type"] = 11;
        $record_data["client_id"] = $mine->client_id;
        $record_data["project_id"] = $mine->project_id;
        $record_data["order_id"] = $id;
        $record_data["creator_id"] = $me->id;
        $record_data["team_id"] = $me->team_id;
        $record_data["department_id"] = $me->department_id;
        $record_data["company_id"] = $me->company_id;
//        $record_data["custom_date"] = $fee_data["fee_datetime"];
//        $record_data["custom_datetime"] = $fee_data["fee_datetime"];

        $operation = [];
        $operation['operation'] = 'item.marker';
        $operation['field'] = 'is_marker';
        $operation['title'] = '标记';
        $operation['before'] = '';
        $operation['after'] = $marker;
        $operation_record_data[] = $operation;

        $record_data["content"] = json_encode($operation_record_data);



        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $mine->marker = $marker;
            $bool = $mine->save();
            if(!$bool) throw new Exception("WL_Common_Order--update--fail");
            else
            {
                $order_operation_record = new WL_Common_Order_Operation_Record;
                $bool_op = $order_operation_record->fill($record_data)->save();
                if($bool_op)
                {
                    $mine->last_operation_datetime = $datetime;
                    $mine->last_operation_date = $datetime;
                    $bool_order = $mine->save();
                    if(!$bool_order) throw new Exception("WL_Common_Order--update--fail");
                }
                else throw new Exception("WL_Common_Order_Operation_Record--insert--fail");
            }

            DB::commit();

            return response_success([],"发布成功!");
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }




    // 【工单】【操作记录】返回-列表-数据
    public function o1__order__item_operation_record_list__datatable_query($post_data)
    {
        $this->get_me();
        $me = $this->me;

        $id  = $post_data["id"];
        $query = WL_Common_Order_Operation_Record::select('*')
            ->with([
                'creator'=>function($query) { $query->select(['id','name']); },
            ])
            ->where(['order_id'=>$id]);
//            ->where(['record_object'=>21,'operate_object'=>61,'item_id'=>$id]);

        if(!empty($post_data['name'])) $query->where('name', 'like', "%{$post_data['name']}%");


        $total = $query->count();

        $draw  = isset($post_data['draw'])  ? $post_data['draw']  : 1;
        $skip  = isset($post_data['start'])  ? $post_data['start']  : 0;
        $limit = isset($post_data['length']) ? $post_data['length'] : 50;

        if(isset($post_data['order']))
        {
            $columns = $post_data['columns'];
            $order = $post_data['order'][0];
            $order_column = $order['column'];
            $order_dir = $order['dir'];

            $field = $columns[$order_column]["data"];
            $query->orderBy($field, $order_dir);
        }
        else $query->orderBy("id", "desc");

        if($limit == -1) $list = $query->get();
        else $list = $query->skip($skip)->take($limit)->withTrashed()->get();

        foreach ($list as $k => $v)
        {
            $list[$k]->encode_id = encode($v->id);

            if($v->owner_id == $me->id) $list[$k]->is_me = 1;
            else $list[$k]->is_me = 0;
        }
//        dd($list->toArray());
        return datatable_response($list, $draw, $total);
    }
    // 【工单】【行程记录】返回-列表-数据
    public function o1__order__item_journey_record_list__datatable_query($post_data)
    {
        $this->get_me();
        $me = $this->me;

        $id  = $post_data["id"];
        $query = WL_Common_Transport_Journey::select('*')
            ->with([
                'creator'=>function($query) { $query->select(['id','name']); },
            ])
//            ->where('operate_type',88)
            ->where('order_id',$id);
//            ->where(['record_object'=>21,'operate_object'=>61,'item_id'=>$id]);

        if(!empty($post_data['name'])) $query->where('name', 'like', "%{$post_data['name']}%");


        $total = $query->count();

        $draw  = isset($post_data['draw'])  ? $post_data['draw'] : 1;
        $skip  = isset($post_data['start'])  ? $post_data['start'] : 0;
        $limit = isset($post_data['length']) ? $post_data['length'] : 50;

        if(isset($post_data['order']))
        {
            $columns = $post_data['columns'];
            $order = $post_data['order'][0];
            $order_column = $order['column'];
            $order_dir = $order['dir'];

            $field = $columns[$order_column]["data"];
            $query->orderBy($field, $order_dir);
        }
        else $query->orderBy("id", "desc");

        if($limit == -1) $list = $query->get();
        else $list = $query->skip($skip)->take($limit)->withTrashed()->get();

        foreach ($list as $k => $v)
        {
            $list[$k]->encode_id = encode($v->id);

            if($v->owner_id == $me->id) $list[$k]->is_me = 1;
            else $list[$k]->is_me = 0;
        }
//        dd($list->toArray());
        return datatable_response($list, $draw, $total);
    }
    // 【工单】【费用记录】返回-列表-数据
    public function o1__order__item_fee_record_list__datatable_query($post_data)
    {
        $this->get_me();
        $me = $this->me;

        $id  = $post_data["id"];
        $query = WL_Common_Fee::select('*')
            ->with([
                'creator'=>function($query) { $query->select(['id','name']); },
            ])
//            ->where('operate_type',88)
            ->where('order_id',$id);
//            ->where(['record_object'=>21,'operate_object'=>61,'item_id'=>$id]);

        if(!empty($post_data['name'])) $query->where('name', 'like', "%{$post_data['name']}%");


        $total = $query->count();

        $draw  = isset($post_data['draw'])  ? $post_data['draw'] : 1;
        $skip  = isset($post_data['start'])  ? $post_data['start'] : 0;
        $limit = isset($post_data['length']) ? $post_data['length'] : 50;

        if(isset($post_data['order']))
        {
            $columns = $post_data['columns'];
            $order = $post_data['order'][0];
            $order_column = $order['column'];
            $order_dir = $order['dir'];

            $field = $columns[$order_column]["data"];
            $query->orderBy($field, $order_dir);
        }
        else $query->orderBy("id", "desc");

        if($limit == -1) $list = $query->get();
        else $list = $query->skip($skip)->take($limit)->withTrashed()->get();

        foreach ($list as $k => $v)
        {
            $list[$k]->encode_id = encode($v->id);

            if($v->owner_id == $me->id) $list[$k]->is_me = 1;
            else $list[$k]->is_me = 0;
        }
//        dd($list->toArray());
        return datatable_response($list, $draw, $total);
    }




    // 【工单】保存数据
    public function o1__order__item_follow_save($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'follow-datetime.required' => '请输入跟进时间！',
//            'name.required' => '请输入联系渠道名称！',
//            'name.unique' => '该部门号已存在！',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'follow-datetime' => 'required',
//            'name' => 'required',
//            'name' => 'required|unique:dk_department,name',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->user_type,[0,1,11,19,81,84,88])) return response_error([],"你没有操作权限！");


        $operate = $post_data["operate"];
        $operate_type = $operate["type"];
        $operate_id = $operate['id'];

        $order = WL_Common_Order::with([])->withTrashed()->find($operate_id);
        if(!$order) return response_error([],"【订单】不存在警告，请刷新页面重试！");


        $datetime = date('Y-m-d H:i:s');

        $operation_record_data = [];

        // 操作
        if(true)
        {
            $operation = [];
            $operation['operation'] = 'item.follow';
            $operation['field'] = '';
            $operation['title'] = '操作';
            $operation['before'] = '';
            $operation['after'] = '跟进';
            $operation_record_data[] = $operation;
        }
        // 时间
        $operation_data["follow_date"] = $post_data['follow-datetime'];
        $operation_data["follow_datetime"] = $post_data['follow-datetime'];
        if(!empty($operation_data["follow_datetime"]))
        {
            $operation = [];
            $operation['field'] = 'follow_datetime';
            $operation['title'] = '时间';
            $operation['before'] = '';
            $operation['after'] = $operation_data["follow_datetime"];
            $operation_record_data[] = $operation;
        }
        // 说明
        $operation_data["follow_description"] = $post_data['follow-description'];
        if(!empty($operation_data["follow_description"]))
        {
            $operation = [];
            $operation['field'] = 'follow_description';
            $operation['title'] = '说明';
            $operation['before'] = '';
            $operation['after'] = $operation_data["follow_description"];
            $operation_record_data[] = $operation;
        }



        $record_data["operate_category"] = 1;
        $record_data["operate_type"] = 1;
        $record_data["client_id"] = $order->client_id;
        $record_data["project_id"] = $order->project_id;
        $record_data["order_id"] = $operate_id;
        $record_data["creator_id"] = $me->id;
        $record_data["team_id"] = $me->team_id;
        $record_data["department_id"] = $me->department_id;
//        $record_data["company_id"] = $me->company_id;
        $record_data["custom_date"] = $operation_data["follow_datetime"];
        $record_data["custom_datetime"] = $operation_data["follow_datetime"];
        $record_data["content"] = json_encode($operation_record_data);
//        $record_data["custom_datetime"] = $datetime;
//        $record_data["custom_date"] = $datetime;





        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $order_operation_record = new WL_Common_Order_Operation_Record;
            $bool_oor = $order_operation_record->fill($record_data)->save();
            if($bool_oor)
            {
//                $mine->timestamps = false;
                $order->last_operation_datetime = $datetime;
                $order->last_operation_date = $datetime;
                $bool_order = $order->save();
                if(!$bool_order) throw new Exception("WL_Common_Order--update--fail");
            }
            else throw new Exception("WL_Common_Order_Operation_Record--insert--fail");

            DB::commit();
            return response_success(['id'=>$order->id]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    // 【工单】保存数据
    public function o1__order__item_journey_save($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'journey-actual-departure-datetime.required' => '请输入实际出发时间！',
            'journey-actual-arrival-datetime.required' => '请输入实际到达时间！',
//            'name.required' => '请输入联系渠道名称！',
//            'name.unique' => '该部门号已存在！',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'journey-actual-departure-datetime' => 'required',
            'journey-actual-arrival-datetime' => 'required',
//            'name' => 'required',
//            'name' => 'required|unique:dk_department,name',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->user_type,[0,1,11,19,81,84,88])) return response_error([],"你没有操作权限！");


        $operate = $post_data["operate"];
        $operate_type = $operate["type"];
        $operate_id = $operate['id'];

        $order = WL_Common_Order::with([])->withTrashed()->find($operate_id);
        if(!$order) return response_error([],"【订单】不存在警告，请刷新页面重试！");


        $datetime = date('Y-m-d H:i:s');

        $operation_record_data = [];

        // 类型
        $journey_type = $post_data['journey-type'];
        if(!empty($journey_type))
        {
            $operation['field'] = 'journey_type';
            $operation['title'] = '类型';
            $operation['before'] = '';
            if($journey_type == 1)
            {
                $operation['after'] = "运输";
            }
            else if($journey_type == 99)
            {
                $operation['after'] = "卸货";
            }
            else if($journey_type == 101)
            {
                $operation['after'] = "空单";
            }
            else
            {
                $operation['after'] = $journey_type;
            }
            $operation_record_data[] = $operation;
        }
        // 出发地
        $journey_departure_place = $post_data['journey-departure-place'];
        if(!empty($journey_departure_place))
        {
            $operation['field'] = 'journey_departure_place';
            $operation['title'] = '出发地';
            $operation['before'] = '';
            $operation['after'] = $journey_departure_place;
            $operation_record_data[] = $operation;
        }
        // 经停地
        $journey_stopover_place = $post_data['journey-stopover-place'];
        if(!empty($journey_stopover_place))
        {
            $operation['field'] = 'journey_stopover_place';
            $operation['title'] = '经停地';
            $operation['before'] = '';
            $operation['after'] = $journey_stopover_place;
            $operation_record_data[] = $operation;
        }
        // 目的地
        $journey_destination_place = $post_data['journey-destination-place'];
        if(!empty($journey_destination_place))
        {
            $operation['field'] = 'journey_destination_place';
            $operation['title'] = '目的地';
            $operation['before'] = '';
            $operation['after'] = $journey_destination_place;
            $operation_record_data[] = $operation;
        }
        // 应出发时间
        $journey_should_departure_datetime = $post_data['journey-should-departure-datetime'];
        if(!empty($journey_should_departure_datetime))
        {
            $operation['field'] = 'journey_should_departure_datetime';
            $operation['title'] = '应出发时间';
            $operation['before'] = '';
            $operation['after'] = $journey_should_departure_datetime;
            $operation_record_data[] = $operation;
        }
        // 应到达时间
        $journey_should_arrival_datetime = $post_data['journey-should-arrival-datetime'];
        if(!empty($journey_should_arrival_datetime))
        {
            $operation['field'] = 'journey_should_arrival_datetime';
            $operation['title'] = '应到达时间';
            $operation['before'] = '';
            $operation['after'] = $journey_should_arrival_datetime;
            $operation_record_data[] = $operation;
        }
        // 实际出发时间
        $journey_actual_departure_datetime = $post_data['journey-actual-departure-datetime'];
        if(!empty($journey_actual_departure_datetime))
        {
            $operation['field'] = 'journey_actual_departure_datetime';
            $operation['title'] = '实际出发时间';
            $operation['before'] = '';
            $operation['after'] = $journey_actual_departure_datetime;
            $operation_record_data[] = $operation;
        }
        // 应到达时间
        $journey_actual_arrival_datetime = $post_data['journey-actual-arrival-datetime'];
        if(!empty($journey_actual_arrival_datetime))
        {
            $operation['field'] = 'journey_actual_arrival_datetime';
            $operation['title'] = '应到达时间';
            $operation['before'] = '';
            $operation['after'] = $journey_actual_arrival_datetime;
            $operation_record_data[] = $operation;
        }
        // 距离
        $journey_distance = $post_data['journey-distance'];
        if(!empty($journey_distance))
        {
            $operation['field'] = 'journey_distance';
            $operation['title'] = '距离';
            $operation['before'] = '';
            $operation['after'] = $journey_distance;
            $operation_record_data[] = $operation;
        }
        // 时效
        $journey_time_limitation = $post_data['journey-time-limitation'];
        if(!empty($journey_time_limitation))
        {
            $operation['field'] = 'journey_time_limitation';
            $operation['title'] = '时效';
            $operation['before'] = '';
            $operation['after'] = $journey_time_limitation;
            $operation_record_data[] = $operation;
        }
        // 实际里程
        $journey_actual_mileage = $post_data['journey-actual-mileage'];
        if(!empty($journey_actual_mileage))
        {
            $operation['field'] = 'journey_actual_mileage';
            $operation['title'] = '实际里程';
            $operation['before'] = '';
            $operation['after'] = $journey_actual_mileage;
            $operation_record_data[] = $operation;
        }
//        // 时间
//        $journey_date = $post_data['journey-datetime'];
//        $journey_datetime = $post_data['journey-datetime'];
//        if(!empty($journey_datetime))
//        {
//            $operation['field'] = 'journey_datetime';
//            $operation['title'] = '时间';
//            $operation['before'] = '';
//            $operation['after'] = $journey_datetime;
//            $operation_record_data[] = $operation;
//        }
        // 备注
        $journey_description = $post_data['journey-description'];
        if(!empty($journey_description))
        {
            $operation['field'] = 'journey_description';
            $operation['title'] = '备注';
            $operation['before'] = '';
            $operation['after'] = $journey_description;
            $operation_record_data[] = $operation;
        }



        $record_data["operate_category"] = 1;
        $record_data["operate_type"] = 71;
        $record_data["client_id"] = $order->client_id;
        $record_data["project_id"] = $order->project_id;
        $record_data["order_id"] = $operate_id;
        $record_data["creator_id"] = $me->id;
        $record_data["team_id"] = $me->team_id;
        $record_data["department_id"] = $me->department_id;
        $record_data["company_id"] = $me->company_id;
//        $record_data["custom_date"] = $journey_date;
//        $record_data["custom_datetime"] = $journey_datetime;
        $record_data["content"] = json_encode($operation_record_data);
//        $record_data["custom_datetime"] = $datetime;
//        $record_data["custom_date"] = $datetime;




        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $journey_data["journey_category"] = 1;
            $journey_data["journey_type"] = $journey_type;
            $journey_data["client_id"] = $order->client_id;
            $journey_data["project_id"] = $order->project_id;
            $journey_data["order_id"] = $operate_id;
            $journey_data["order_assign_date"] = $order->assign_date;
            $journey_data["order_task_date"] = $order->task_date;
            $journey_data["car_id"] = $order->car_id;
            $journey_data["driver_id"] = $order->driver_id;
            $journey_data["creator_id"] = $me->id;
            $journey_data["department_id"] = $me->department_id;
            $journey_data["team_id"] = $me->team_id;

            $journey_data["transport_departure_place"] = $journey_departure_place;
            $journey_data["transport_stopover_place"] = $journey_stopover_place;
            $journey_data["transport_destination_place"] = $journey_destination_place;
            $journey_data["transport_distance"] = !empty($journey_distance) ? $journey_distance : 0;
            $journey_data["transport_time_limitation"] = !empty($journey_time_limitation) ? ($journey_time_limitation * 60) : 0;
            $journey_data["transport_actual_mileage"] = !empty($journey_actual_mileage) ? $journey_actual_mileage : 0;
            $journey_data["should_departure_datetime"] = $journey_should_departure_datetime;
            $journey_data["should_arrival_datetime"] = $journey_should_arrival_datetime;
            $journey_data["actual_departure_datetime"] = $journey_actual_departure_datetime;
            $journey_data["actual_arrival_datetime"] = $journey_actual_arrival_datetime;
            $journey_data["description"] = $journey_description;

            $journey = new WL_Common_Transport_Journey();
            $bool_journey = $journey->fill($journey_data)->save();
            if($bool_journey)
            {
                $record_data['custom_id'] = $journey->id;

                $order_operation_record = new WL_Common_Order_Operation_Record;
                $bool_oor = $order_operation_record->fill($record_data)->save();
                if($bool_oor)
                {
                    $journey->order_operation_record_id = $order_operation_record->id;
                    $bool_journey_2 = $journey->save();
                    if(!$bool_journey_2) throw new Exception("WL_Common_Transport_Journey--update--fail");

                    $order = WL_Common_Order::lockForUpdate()->find($operate_id);

                    $order->transport_actual_mileage += $journey_actual_mileage;

                    $order->last_operation_datetime = $datetime;
                    $order->last_operation_date = $datetime;
                    $bool_order = $order->save();
                    if(!$bool_order) throw new Exception("WL_Common_Order--update--fail");
                }
                else throw new Exception("WL_Common_Order_Operation_Record--insert--fail");
            }
            else throw new Exception("WL_Common_Transport_Journey--insert--fail");



            DB::commit();
            return response_success(['id'=>$order->id]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    // 【工单】保存数据
    public function o1__order__item_fee_save($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'fee-type.required' => '请选择类型！',
//            'fee-title.required' => '请输入名目！',
            'fee-amount.required' => '请输入金额！',
            'fee-datetime.required' => '请输入时间！',
//            'name.unique' => '该部门号已存在！',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'fee-type' => 'required',
//            'fee-title' => 'required',
            'fee-amount' => 'required',
            'fee-datetime' => 'required',
//            'name' => 'required|unique:dk_department,name',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $this->get_me();
        $me = $this->me;

//        if(!in_array($me->staff_category,[0,1,11,19])) return response_error([],"你没有操作权限！");


        $operate = $post_data["operate"];
        $operate_type = $operate["type"];
        $operate_id = $operate['id'];

        $fee_type = $post_data['fee-type'];
        if(!in_array($fee_type,[1,99,101,111])) return response_error([],"费用类型有误！");


        $order = WL_Common_Order::with([])->withTrashed()->find($operate_id);
        if(!$order) return response_error([],"【订单】不存在警告，请刷新页面重试！");

        $timestamp = time();
        $datetime = date('Y-m-d H:i:s', $timestamp);


        $operation_record_data = [];


        // 操作
        if(true)
        {
            $operation = [];
            $operation['operation'] = 'item.fee';
            $operation['field'] = '';
            $operation['title'] = '操作';
            $operation['before'] = '';
            $operation['after'] = '费用记录';
            $operation_record_data[] = $operation;
        }
        // 类型
        $fee_type = $post_data['fee-type'];
        if(!empty($fee_type))
        {
            $operation = [];
            $operation['field'] = 'fee_type';
            $operation['title'] = '类型';
            $operation['before'] = '';
            if($fee_type == 1)
            {
                $operation['after'] = "收入";
            }
            else if($fee_type == 99)
            {
                $operation['after'] = "费用";
            }
            else if($fee_type == 101)
            {
                $operation['after'] = "订单扣款";
            }
            else if($fee_type == 111)
            {
                $operation['after'] = "司机罚款";
            }
            else
            {
                $operation['after'] = $fee_type;
            }
            $operation_record_data[] = $operation;
        }
        // 时间
        $fee_datetime = $post_data['fee-datetime'];
        if(!empty($fee_datetime))
        {
            $operation = [];
            $operation['field'] = 'fee_datetime';
            $operation['title'] = '时间';
            $operation['before'] = '';
            $operation['after'] = $fee_datetime;
            $operation_record_data[] = $operation;
        }
        // 金额
        $fee_amount = $post_data['fee-amount'];
        if(!empty($fee_amount))
        {
            $operation = [];
            $operation['field'] = 'fee_amount';
            $operation['title'] = '金额';
            $operation['before'] = '';
            $operation['after'] = $fee_amount;
            $operation_record_data[] = $operation;
        }
        // 名目
//        $fee_title = $post_data['fee-title'];
//        if(!empty($fee_title))
//        {
//            $operation = [];
//            $operation['field'] = 'fee_title';
//            $operation['title'] = '名目';
//            $operation['before'] = '';
//            $operation['after'] = $fee_title;
//            $operation_record_data[] = $operation;
//        }
        $fee_title_key = 0;
        if($fee_type == 1)
        {
            $fee_title = $post_data['fee-title-for-receipt'];
        }
        else if($fee_type == 99)
        {
            $fee_title = $post_data['fee-title-for-fee'];
            $key = array_search($fee_title,config('wl.common-config.fee_title'));
            if($key) $fee_title_key = $key;
        }
        else if($fee_type == 101)
        {
            $fee_title = $post_data['fee-title-for-deduction'];
            $key = array_search($fee_title,config('wl.common-config.deduction_title'));
            if($key) $fee_title_key = $key;
        }
        else if($fee_type == 111)
        {
            $fee_title = $post_data['fee-title-for-fine'];
            $key = array_search($fee_title,config('wl.common-config.fine_title'));
            if($key) $fee_title_key = $key;
        }
        if(!empty($fee_title))
        {
            $operation = [];
            $operation['field'] = 'fee_title';
            $operation['title'] = '名目';
            $operation['before'] = '';
            $operation['after'] = $fee_title;
            $operation_record_data[] = $operation;
        }
        else return response_error([],"【名目】不能为空！");
        // 说明
        $fee_description = $post_data['fee-description'];
        if(!empty($fee_description))
        {
            $operation = [];
            $operation['field'] = 'fee_description';
            $operation['title'] = '说明';
            $operation['before'] = '';
            $operation['after'] = $fee_description;
            $operation_record_data[] = $operation;
        }


        // 记录类型
        $fee_record_type = $post_data['fee-record-type'];
        if(!empty($fee_record_type))
        {
            $operation = [];
            $operation['field'] = 'fee_record_type';
            $operation['title'] = '记录类型';
            $operation['before'] = '';
            if($fee_record_type == 1)
            {
                $operation['after'] = "普通记录";
            }
            else if($fee_record_type == 81)
            {
                $operation['after'] = "财务入账";
            }
            else if($fee_record_type == 41)
            {
                $operation['after'] = "代收";
            }
            else if($fee_record_type == 49)
            {
                $operation['after'] = "垫付";
            }
            else
            {
                $operation['after'] = $fee_record_type;
            }
            $operation_record_data[] = $operation;
        }

        // 当记录类型为[财务入账时]
        if(in_array($fee_type,[1,99]) && $fee_record_type == 81)
        {
            // 交易时间
            $transaction_datetime = $post_data['fee-transaction-datetime'];
            if(!empty($transaction_datetime))
            {
                $operation = [];
                $operation['field'] = 'transaction_datetime';
                $operation['title'] = '交易时间';
                $operation['before'] = '';
                $operation['after'] = $transaction_datetime;
                $operation_record_data[] = $operation;
            }
            // 付款方式
            $transaction_payment_method = $post_data['fee-transaction-payment-method'];
            if(!empty($transaction_payment_method))
            {
                $operation = [];
                $operation['field'] = 'transaction_payment_method';
                $operation['title'] = '付款方式';
                $operation['before'] = '';
                $operation['after'] = $transaction_payment_method;
                $operation_record_data[] = $operation;
            }
            // 交易账号
//            $transaction_account = $post_data['fee-transaction-account'];
            // 付款账号
            $transaction_account_from = $post_data['fee-transaction-account-from'];
            if(!empty($transaction_account_from))
            {
                $operation = [];
                $operation['field'] = 'transaction_account_from';
                $operation['title'] = '付款账号';
                $operation['before'] = '';
                $operation['after'] = $transaction_account_from;
                $operation_record_data[] = $operation;
            }
            // 收款账号
            $transaction_account_to = $post_data['fee-transaction-account-to'];
            if(!empty($transaction_account_to))
            {
                $operation['field'] = 'transaction_account_to';
                $operation['title'] = '收款账号';
                $operation['before'] = '';
                $operation['after'] = $transaction_account_to;
                $operation_record_data[] = $operation;
            }
            // 交易单号
            $transaction_reference_no = $post_data['fee-transaction-reference-no'];
            if(!empty($transaction_reference_no))
            {
                $operation = [];
                $operation['field'] = 'transaction_reference_no';
                $operation['title'] = '交易单号';
                $operation['before'] = '';
                $operation['after'] = $transaction_reference_no;
                $operation_record_data[] = $operation;
            }
            // 交易说明
            $transaction_description = $post_data['fee-transaction-description'];
            if(!empty($transaction_description))
            {
                $operation = [];
                $operation['field'] = 'transaction_description';
                $operation['title'] = '交易说明';
                $operation['before'] = '';
                $operation['after'] = $transaction_description;
                $operation_record_data[] = $operation;
            }
        }


        $record_data["operate_category"] = 81;
        $record_data["operate_type"] = 1;
        $record_data["client_id"] = $order->client_id;
        $record_data["project_id"] = $order->project_id;
        $record_data["order_id"] = $operate_id;
        $record_data["creator_id"] = $me->id;
        $record_data["company_id"] = $me->company_id;
        $record_data["department_id"] = $me->department_id;
        $record_data["team_id"] = $me->team_id;
        $record_data["custom_date"] = $fee_datetime;
        $record_data["custom_datetime"] = $fee_datetime;
        $record_data["content"] = json_encode($operation_record_data);


        // 费用记录
//        $fee_data = $operation_data;
        $fee_data["fee_category"] = 1;
        $fee_data["fee_type"] = $fee_type;
        $fee_data["fee_date"] = $fee_datetime;
        $fee_data["fee_datetime"] = $fee_datetime;
        $fee_data["fee_amount"] = $fee_amount;
        $fee_data["fee_title"] = $fee_title;
        $fee_data["fee_title_num"] = $fee_title_key;
        $fee_data["fee_description"] = $fee_description;

        $fee_data["client_id"] = $order->client_id;
        $fee_data["project_id"] = $order->project_id;
        $fee_data["order_id"] = $operate_id;
        $fee_data["order_assign_date"] = $order->assign_date;
        $fee_data["order_task_date"] = $order->task_date;
        $fee_data["car_id"] = $order->car_id;
        $fee_data["driver_id"] = $order->driver_id;
        $fee_data["creator_id"] = $me->id;
        $fee_data["company_id"] = $me->company_id;
        $fee_data["department_id"] = $me->department_id;
        $fee_data["team_id"] = $me->team_id;
        if(in_array($fee_type,[1,99]) && $fee_record_type == 81)
        {
            $record_data["operate_type"] = 88;

            $fee_data["is_recorded"] = 1;
            $fee_data["recorder_id"] = $me->id;
            $fee_data["recorded_date"] = $datetime;
            $fee_data["recorded_datetime"] = $datetime;
        }


        // 财务记录
        if(in_array($fee_type,[1,99]) && $fee_record_type == 81)
        {
            $finance_data["transaction_category"] = 1;
            $finance_data["transaction_type"] = $fee_type;
            $finance_data["transaction_date"] = $transaction_datetime;
            $finance_data["transaction_datetime"] = $transaction_datetime;
            $finance_data["transaction_amount"] = $fee_amount;
            $finance_data["transaction_title"] = $fee_title;
            $finance_data["transaction_description"] = $transaction_description;
            $finance_data["transaction_payment_method"] = $transaction_payment_method;
            $finance_data["transaction_account_from"] = $transaction_account_from;
            $finance_data["transaction_account_to"] = $transaction_account_to;
            $finance_data["transaction_reference_no"] = $transaction_reference_no;

            $finance_data["client_id"] = $order->client_id;
            $finance_data["project_id"] = $order->project_id;
            $finance_data["order_id"] = $operate_id;
            $finance_data["order_assign_date"] = $order->assign_date;
            $finance_data["order_task_date"] = $order->task_date;
            $finance_data["car_id"] = $order->car_id;
            $finance_data["driver_id"] = $order->driver_id;
            $finance_data["creator_id"] = $me->id;
            $finance_data["company_id"] = $me->company_id;
            $finance_data["department_id"] = $me->department_id;
            $finance_data["team_id"] = $me->team_id;
        }


        // 启动数据库事务
        DB::beginTransaction();
        try
        {

            $fee = new WL_Common_Fee;
            $bool_fee = $fee->fill($fee_data)->save();
            if($bool_fee)
            {
                $record_data["fee_id"] = $fee->id;

                // 财务记录
                if(in_array($fee_type,[1,99]) && $fee_record_type == 81)
                {
                    $finance = new WL_Common_Finance;
                    $finance_data["fee_id"] = $fee->id;
                    $bool_finance = $finance->fill($finance_data)->save();
                    if($bool_finance)
                    {
                        $record_data["finance_id"] = $finance->id;

                        $fee->finance_id = $finance->id;
                        $bool_fee_2 = $fee->save();
                        if(!$bool_fee_2) throw new Exception("WL_Common_Fee--update--fail");
                    }
                    else throw new Exception("WL_Common_Finance--update--fail");
                }

                $order_operation_record = new WL_Common_Order_Operation_Record;
                $bool_oor = $order_operation_record->fill($record_data)->save();
                if($bool_oor)
                {
                    $fee->order_operation_record_id = $order_operation_record->id;
                    $bool_fee_3 = $fee->save();
                    if(!$bool_fee_3) throw new Exception("WL_Common_Fee--update--fail");


                    $order = WL_Common_Order::lockForUpdate()->find($operate_id);
                    if($fee_data["fee_type"] == 1)
                    {
                        $order->financial_income_total += $post_data['fee-amount'];
                    }
                    else if($fee_data["fee_type"] == 99)
                    {
                        $order->financial_expense_total += $post_data['fee-amount'];
                    }
                    else if($fee_data["fee_type"] == 101)
                    {
                        $order->financial_deduction_total += $post_data['fee-amount'];
                    }
                    else if($fee_data["fee_type"] == 111)
                    {
                        $order->financial_fine_total += $post_data['fee-amount'];
                    }
                    $order->last_operation_datetime = $datetime;
                    $order->last_operation_date = $datetime;
                    $bool_order = $order->save();
                    if(!$bool_order) throw new Exception("WL_Common_Order--update--fail");
                }
                else throw new Exception("WL_Staff_Record_Operation--insert--fail");
            }
            else throw new Exception("WL_Common_Fee--insert--fail");

            DB::commit();
            return response_success(['order'=>$order]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    // 【工单】保存数据
    public function o1__order__item_trade_save($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
            'fee-datetime.required' => '请输入成交时间！',
            'fee-amount.required' => '请输入金额！',
            'fee-name.required' => '请输入名目！',
//            'name.unique' => '该部门号已存在！',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
            'fee-datetime' => 'required',
            'fee-amount' => 'required',
            'fee-name' => 'required',
//            'name' => 'required|unique:dk_department,name',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $this->get_me();
        $me = $this->me;
        if(!in_array($me->user_type,[0,1,11,19,81,84,88])) return response_error([],"你没有操作权限！");


        $operate = $post_data["operate"];
        $operate_type = $operate["type"];
        $operate_id = $operate['id'];

        $mine = WL_Common_Order::with([])->withTrashed()->find($operate_id);
        if(!$mine) return response_error([],"不存在警告，请刷新页面重试！");


        $datetime = date('Y-m-d H:i:s');

        $follow_update = [];


        $trade = new DK_Client_Trade_Record;

        $trade_data["fee_category"] = 1;
        $trade_data["trade_type"] = 1;
        $trade_data["client_id"] = $me->client_id;
        $trade_data["delivery_id"] = $operate_id;
        $trade_data["creator_id"] = $me->id;

        $trade_data["title"] = $post_data['transaction-title'];

        $trade_data["transaction_datetime"] = $post_data['transaction-datetime'];
        if(!empty($trade_data["transaction_datetime"]))
        {
            $update['field'] = 'transaction_datetime';
            $update['before'] = '';
            $update['after'] = $trade_data["transaction_datetime"];
            $follow_update[] = $update;
        }
        $trade_data["transaction_date"] = $post_data['transaction-datetime'];

        $trade_data["transaction_count"] = $post_data['transaction-count'];
        if(!empty($trade_data["transaction_count"]))
        {
            $update['field'] = 'transaction_count';
            $update['before'] = '';
            $update['after'] = $trade_data["transaction_count"];
            $follow_update[] = $update;
        }
        $trade_data["transaction_amount"] = $post_data['transaction-amount'];
        if(!empty($trade_data["transaction_amount"]))
        {
            $update['field'] = 'transaction_amount';
            $update['before'] = '';
            $update['after'] = $trade_data["transaction_amount"];
            $follow_update[] = $update;
        }

        $trade_data["transaction_pay_account"] = $post_data['transaction-pay-account'];
        $trade_data["transaction_receipt_account"] = $post_data['transaction-receipt-account'];
        $trade_data["transaction_order_number"] = $post_data['transaction-order-number'];

        $trade_data["description"] = $post_data['transaction-description'];
        if(!empty($trade_data["description"]))
        {
            $update['field'] = 'transaction_description';
            $update['before'] = '';
            $update['after'] = $trade_data["description"];
            $follow_update[] = $update;
        }


        $follow = new DK_Client_Follow_Record;

        $follow_data["follow_category"] = 1;
        $follow_data["follow_type"] = 88;
        $follow_data["client_id"] = $me->client_id;
        $follow_data["delivery_id"] = $operate_id;
        $follow_data["creator_id"] = $me->id;
        $follow_data["custom_text_1"] = json_encode($follow_update);
//        $follow_data["follow_datetime"] = $datetime;
//        $follow_data["follow_date"] = $datetime;


        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $bool_t = $trade->fill($trade_data)->save();
            if($bool_t)
            {
                $follow_data['custom_id'] = $trade->id;
                $bool_f = $follow->fill($follow_data)->save();
                if($bool_f)
                {
                    $trade->follow_id = $follow->id;
                    $bool_t_2 = $trade->save();
                    if(!$bool_t_2) throw new Exception("DK_Client_Trade_Record--update--fail");

//                    $mine = DK_Pivot_Client_Delivery::lockForUpdate()->withTrashed()->find($operate_id);
//
////                $mine->timestamps = false;
//                    $mine->transaction_num += 1;
//                    $mine->transaction_count += $post_data['transaction-count'];
//                    $mine->transaction_amount += $post_data['transaction-amount'];
//                    $mine->transaction_datetime = $post_data['transaction-datetime'];
//                    $mine->transaction_date = $post_data['transaction-datetime'];
                    $mine->last_operation_datetime = $datetime;
                    $mine->last_operation_date = $datetime;
                    $bool_d = $mine->save();
                    if(!$bool_d) throw new Exception("DK_Pivot_Client_Delivery--update--fail");
                }
                else throw new Exception("DK_Client_Follow_Record--insert--fail");
            }
            else throw new Exception("DK_Client_Trade_Record--insert--fail");

            DB::commit();
            return response_success(['id'=>$mine->id]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    // 【工单】保存数据
    public function o1__order__item_financial__accounting_save($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
//            'fee-title.required' => '请输入名目！',
//            'fee-amount.required' => '请输入金额！',
//            'fee-datetime.required' => '请输入时间！',
//            'name.unique' => '该部门号已存在！',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
//            'fee-title' => 'required',
//            'fee-amount' => 'required',
//            'fee-datetime' => 'required',
//            'name' => 'required|unique:dk_department,name',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $this->get_me();
        $me = $this->me;

        if(!in_array($me->user_type,[0,1,11,19])) return response_error([],"你没有操作权限！");


        $operate = $post_data["operate"];
        $operate_type = $operate["type"];
        $operate_id = $operate['id'];


        $order = WL_Common_Order::with([])->withTrashed()->find($operate_id);
        if(!$order) return response_error([],"【订单】不存在警告，请刷新页面重试！");

        $timestamp = time();
        $datetime = date('Y-m-d H:i:s', $timestamp);


        $order_update_date = [];
        $operation_record_data = [];

        // 操作
        if(true)
        {
            $operation = [];
            $operation['operation'] = 'item_financial_accounting_set';
            $operation['field'] = '';
            $operation['title'] = '操作';
            $operation['before'] = '';
            $operation['after'] = '财务核算';
            $operation_record_data[] = $operation;
        }
        // 时间
//        $accounting_datetime = $post_data['accounting-datetime'];
//        if(!empty($accounting_datetime))
//        {
//            $operation = [];
//            $operation['field'] = 'accounting_datetime';
//            $operation['title'] = '时间';
//            $operation['before'] = '';
//            $operation['after'] = $accounting_datetime;
//            $operation_record_data[] = $operation;
//        }
//        // 运费现金
//        $accounting_freight_cash = (float)$post_data['accounting_freight_cash'];
//        if((float)$order->financial_receipt_for_freight_cash != $accounting_freight_cash)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_receipt_for_freight_cash';
//            $operation['title'] = '运费现金';
//            $operation['before'] = (float)$order->financial_receipt_for_freight_cash;
//            $operation['after'] = $accounting_freight_cash;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_receipt_for_freight_cash'] = $accounting_freight_cash;
//        }
//        // 运费油卡
//        $financial_receipt_for_freight_oil_card = (float)$post_data['accounting_freight_oil_card'];
//        if((float)$order->financial_receipt_for_freight_oil_card != $financial_receipt_for_freight_oil_card)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_receipt_for_freight_oil_card';
//            $operation['title'] = '运费油卡';
//            $operation['before'] = (float)$order->financial_receipt_for_freight_oil_card;
//            $operation['after'] = $financial_receipt_for_freight_oil_card;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_receipt_for_freight_oil_card'] = $financial_receipt_for_freight_oil_card;
//        }
        // 运费现金
        $accounting_freight_amount = (float)$post_data['accounting_freight_amount'];
        if((float)$order->freight_amount != $accounting_freight_amount)
        {
            $operation = [];
            $operation['field'] = 'freight_amount';
            $operation['title'] = '运费';
            $operation['before'] = (float)$order->freight_amount;
            $operation['after'] = $accounting_freight_amount;
            $operation_record_data[] = $operation;

            $order_update_date['freight_amount'] = $accounting_freight_amount;
        }
        // 运费现金
//        $accounting_freight_cash = (float)$post_data['accounting_freight_cash'];
//        if((float)$order->freight_amount != $accounting_freight_cash)
//        {
//            $operation = [];
//            $operation['field'] = 'freight_amount';
//            $operation['title'] = '运费现金';
//            $operation['before'] = (float)$order->freight_amount;
//            $operation['after'] = $accounting_freight_cash;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['freight_amount'] = $accounting_freight_cash;
//        }
        // 运费油卡
        $accounting_freight_oil_card = (float)$post_data['accounting_freight_oil_card'];
        if((float)$order->freight_oil_card_amount != $accounting_freight_oil_card)
        {
            $operation = [];
            $operation['field'] = 'freight_oil_card_amount';
            $operation['title'] = '油卡';
            $operation['before'] = (float)$order->freight_oil_card_amount;
            $operation['after'] = $accounting_freight_oil_card;
            $operation_record_data[] = $operation;

            $order_update_date['freight_oil_card_amount'] = $accounting_freight_oil_card;
        }
        // 串点运费
        $freight_extra_amount = (float)$post_data['accounting_freight_extra_amount'];
        if((float)$order->freight_extra_amount != $freight_extra_amount)
        {
            $operation = [];
            $operation['field'] = 'freight_extra_amount';
            $operation['title'] = '串点费';
            $operation['before'] = (float)$order->freight_extra_amount;
            $operation['after'] = $freight_extra_amount;
            $operation_record_data[] = $operation;

            $order_update_date['freight_extra_amount'] = $freight_extra_amount;
        }
        // 共建车费
//        $cooperative_vehicle_amount = (float)$post_data['accounting_cooperative_vehicle_amount'];
//        if((float)$order->cooperative_vehicle_amount != $cooperative_vehicle_amount)
//        {
//            $operation = [];
//            $operation['field'] = 'freight_extra_amount';
//            $operation['title'] = '共建车费';
//            $operation['before'] = (float)$order->cooperative_vehicle_amount;
//            $operation['after'] = $cooperative_vehicle_amount;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['cooperative_vehicle_amount'] = $cooperative_vehicle_amount;
//        }
        // 外请车费
        $external_car_price = (float)$post_data['accounting_external_car_price'];
        if((float)$order->external_car_price != $external_car_price)
        {
            $operation = [];
            $operation['field'] = 'freight_extra_amount';
            $operation['title'] = '外请车费';
            $operation['before'] = (float)$order->external_car_price;
            $operation['after'] = $external_car_price;
            $operation_record_data[] = $operation;

            $order_update_date['external_car_price'] = $external_car_price;
        }


        // 开票费用(支出)
        $financial_cost_for_invoice = (float)$post_data['accounting_cost_invoice'];
        if((float)$order->financial_cost_for_invoice != $financial_cost_for_invoice)
        {
            $operation = [];
            $operation['field'] = 'financial_cost_for_invoice';
            $operation['title'] = '开票费';
            $operation['before'] = (float)$order->financial_cost_for_invoice;
            $operation['after'] = $financial_cost_for_invoice;
            $operation_record_data[] = $operation;

            $order_update_date['financial_cost_for_invoice'] = $financial_cost_for_invoice;
        }
        // 信息费
        $financial_fee_for_information = (float)$post_data['accounting_information'];
        if((float)$order->financial_fee_for_information != $financial_fee_for_information)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_information';
            $operation['title'] = '信息费';
            $operation['before'] = (float)$order->financial_fee_for_information;
            $operation['after'] = $financial_fee_for_information;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_information'] = $financial_fee_for_information;
        }
        // 燃料费用(支出)
        $financial_cost_for_fuel = (float)$post_data['accounting_cost_fuel'];
        if((float)$order->financial_cost_for_fuel != $financial_cost_for_fuel)
        {
            $operation = [];
            $operation['field'] = 'financial_cost_for_fuel';
            $operation['title'] = '燃料费';
            $operation['before'] = (float)$order->financial_cost_for_fuel;
            $operation['after'] = $financial_cost_for_fuel;
            $operation_record_data[] = $operation;

            $order_update_date['financial_cost_for_fuel'] = $financial_cost_for_fuel;
        }
        // 过路费用(支出)
        $financial_cost_for_toll = (float)$post_data['accounting_cost_toll'];
        if((float)$order->financial_cost_for_toll != $financial_cost_for_toll)
        {
            $operation = [];
            $operation['field'] = 'financial_cost_for_toll';
            $operation['title'] = '过路费';
            $operation['before'] = (float)$order->financial_cost_for_toll;
            $operation['after'] = $financial_cost_for_toll;
            $operation_record_data[] = $operation;

            $order_update_date['financial_cost_for_toll'] = $financial_cost_for_toll;
        }
        // 司机费用(支出)
        $financial_cost_for_driver = (float)$post_data['accounting_cost_driver'];
        if((float)$order->financial_cost_for_driver != $financial_cost_for_driver)
        {
            $operation = [];
            $operation['field'] = 'financial_cost_for_driver';
            $operation['title'] = '	驾驶费';
            $operation['before'] = (float)$order->financial_cost_for_driver;
            $operation['after'] = $financial_cost_for_driver;
            $operation_record_data[] = $operation;

            $order_update_date['financial_cost_for_driver'] = $financial_cost_for_driver;
        }
        // 车辆费用(支出)
        $financial_cost_for_vehicle = (float)$post_data['accounting_cost_vehicle'];
        if((float)$order->financial_cost_for_vehicle != $financial_cost_for_vehicle)
        {
            $operation = [];
            $operation['field'] = 'financial_cost_for_vehicle';
            $operation['title'] = '	车损费';
            $operation['before'] = (float)$order->financial_cost_for_vehicle;
            $operation['after'] = $financial_cost_for_vehicle;
            $operation_record_data[] = $operation;

            $order_update_date['financial_cost_for_vehicle'] = $financial_cost_for_vehicle;
        }
        // 其他费用(支出)
        $financial_cost_for_others = (float)$post_data['accounting_cost_others'];
        if((float)$order->financial_cost_for_others != $financial_cost_for_others)
        {
            $operation = [];
            $operation['field'] = 'financial_cost_for_others';
            $operation['title'] = '其他费用(支出)';
            $operation['before'] = (float)$order->financial_cost_for_others;
            $operation['after'] = $financial_cost_for_others;
            $operation_record_data[] = $operation;

            $order_update_date['financial_cost_for_others'] = $financial_cost_for_others;
        }


        // 发票金额(收入)
//        $financial_receipt_for_invoice_amount = (float)$post_data['accounting_invoice_amount'];
//        if((float)$order->financial_receipt_for_invoice_amount != $financial_receipt_for_invoice_amount)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_receipt_for_invoice_amount';
//            $operation['title'] = '发票金额(收)';
//            $operation['before'] = (float)$order->financial_receipt_for_invoice_amount;
//            $operation['after'] = $financial_receipt_for_invoice_amount;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_receipt_for_invoice_amount'] = $financial_receipt_for_invoice_amount;
//        }
        // 发票税点(收入)
//        $financial_receipt_for_invoice_point = (float)$post_data['accounting_invoice_point'];
//        if((float)$order->financial_receipt_for_invoice_point != $financial_receipt_for_invoice_point)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_receipt_for_invoice_point';
//            $operation['title'] = '发票税点(收)';
//            $operation['before'] = (float)$order->financial_receipt_for_invoice_point;
//            $operation['after'] = $financial_receipt_for_invoice_point;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_receipt_for_invoice_point'] = $financial_receipt_for_invoice_point;
//        }
        // 发票抵扣收入(收入)
//        $financial_receipt_for_invoice_total = (float)$post_data['accounting_invoice_total'];
//        $financial_receipt_for_invoice_total = round($financial_receipt_for_invoice_amount * $financial_receipt_for_invoice_point);
//        if((float)$order->financial_receipt_for_invoice_total != $financial_receipt_for_invoice_total)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_receipt_for_invoice_total';
//            $operation['title'] = '发票抵扣收入(收)';
//            $operation['before'] = (float)$order->financial_receipt_for_invoice_total;
//            $operation['after'] = $financial_receipt_for_invoice_total;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_receipt_for_invoice_total'] = $financial_receipt_for_invoice_total;
//        }


        // 开票金额(支出)
        $financial_fee_for_invoice_amount = (float)$post_data['accounting_fee_invoice_amount'];
        if((float)$order->financial_fee_for_invoice_amount != $financial_fee_for_invoice_amount)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_invoice_amount';
            $operation['title'] = '开票金额';
            $operation['before'] = (float)$order->financial_fee_for_invoice_amount;
            $operation['after'] = $financial_fee_for_invoice_amount;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_invoice_amount'] = $financial_fee_for_invoice_amount;
        }
        // 开票税点(支出)
        $financial_fee_for_invoice_point = (float)$post_data['accounting_fee_invoice_point'];
        if((float)$order->financial_fee_for_invoice_point != $financial_fee_for_invoice_point)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_invoice_point';
            $operation['title'] = '开票税点';
            $operation['before'] = (float)$order->financial_fee_for_invoice_point;
            $operation['after'] = $financial_fee_for_invoice_point;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_invoice_point'] = $financial_fee_for_invoice_point;
        }
        // 开票支出(支出)
//        $financial_fee_for_invoice_total = (float)$post_data['accounting_fee_invoice_total'];
//        if((float)$order->financial_fee_for_invoice_total != $financial_fee_for_invoice_total)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_fee_for_invoice_total';
//            $operation['title'] = '开票成本(支)';
//            $operation['before'] = (float)$order->financial_fee_for_invoice_total;
//            $operation['after'] = $financial_fee_for_invoice_total;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_fee_for_invoice_total'] = $financial_fee_for_invoice_total;
//        }
        // 开票成本(支出)
//        $financial_cost_for_invoice = round($financial_fee_for_invoice_amount * $financial_fee_for_invoice_point);
//        if((float)$order->financial_cost_for_invoice != $financial_cost_for_invoice)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_cost_for_invoice';
//            $operation['title'] = '开票成本(支)';
//            $operation['before'] = (float)$order->financial_cost_for_invoice;
//            $operation['after'] = $financial_cost_for_invoice;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_cost_for_invoice'] = $financial_cost_for_invoice;
//        }




        // 燃料-单价
        $fuel_unit_price = (float)$post_data['accounting_fuel_unit_price'];
        if((float)$order->fuel_unit_price != $fuel_unit_price)
        {
            $operation = [];
            $operation['field'] = 'oil_unit_price';
            $operation['title'] = '燃料单价';
            $operation['before'] = (float)$order->fuel_unit_price;
            $operation['after'] = $fuel_unit_price;
            $operation_record_data[] = $operation;

            $order_update_date['fuel_unit_price'] = $fuel_unit_price;
        }
        // 燃料-耗量
        $fuel_consumption = (float)$post_data['accounting_fuel_consumption'];
        if((float)$order->fuel_consumption != $fuel_consumption)
        {
            $operation = [];
            $operation['field'] = 'fuel_consumption';
            $operation['title'] = '燃料耗量';
            $operation['before'] = (float)$order->fuel_consumption;
            $operation['after'] = $fuel_consumption;
            $operation_record_data[] = $operation;

            $order_update_date['fuel_consumption'] = $fuel_consumption;
        }
        // 燃料-公里数
        $fuel_mileage = (int)$post_data['accounting_fuel_mileage'];
        if((float)$order->fuel_mileage != $fuel_mileage)
        {
            $operation = [];
            $operation['field'] = 'fuel_mileage';
            $operation['title'] = '燃料里程';
            $operation['before'] = (int)$order->fuel_mileage;
            $operation['after'] = $fuel_mileage;
            $operation_record_data[] = $operation;

            $order_update_date['fuel_mileage'] = $fuel_mileage;
        }



        // 油费-油卡
//        $financial_fee_for_oil_card = (float)$post_data['accounting_oil_card'];
//        if((float)$order->financial_fee_for_oil_card != $financial_fee_for_oil_card)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_fee_for_oil_card';
//            $operation['title'] = '油费-油卡';
//            $operation['before'] = (float)$order->financial_fee_for_oil_card;
//            $operation['after'] = $financial_fee_for_oil_card;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_fee_for_oil_card'] = $financial_fee_for_oil_card;
//        }
        // 油费-现金
//        $financial_fee_for_oil_cash = (float)$post_data['accounting_oil_cash'];
//        if((float)$order->financial_fee_for_oil_cash != $financial_fee_for_oil_cash)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_fee_for_oil_cash';
//            $operation['title'] = '油费-现金';
//            $operation['before'] = (float)$order->financial_fee_for_oil_cash;
//            $operation['after'] = $financial_fee_for_oil_cash;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_fee_for_oil_cash'] = $financial_fee_for_oil_cash;
//        }
        // 总油气费
//        $financial_fee_for_oil_total = (float)$post_data['accounting_oil_total'];
//        $financial_fee_for_oil_total = (float)($financial_fee_for_oil_card + $financial_fee_for_oil_cash);
//        if((float)$order->financial_fee_for_oil_total != $financial_fee_for_oil_total)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_fee_for_oil_total';
//            $operation['title'] = '总油气费';
//            $operation['before'] = (float)$order->financial_fee_for_oil_total;
//            $operation['after'] = $financial_fee_for_oil_total;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_fee_for_oil_total'] = $financial_fee_for_oil_total;
//        }
        // 油费-公里数
//        $oil_mileage = (int)$post_data['accounting_oil_mileage'];
//        if((float)$order->oil_mileage != $oil_mileage)
//        {
//            $operation = [];
//            $operation['field'] = 'oil_mileage';
//            $operation['title'] = '油费-公里数';
//            $operation['before'] = (int)$order->oil_mileage;
//            $operation['after'] = $oil_mileage;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['oil_mileage'] = $oil_mileage;
//        }
        // 油费-油耗
//        $oil_consumption = (float)$post_data['accounting_oil_consumption'];
//        if((float)$order->oil_consumption != $oil_consumption)
//        {
//            $operation = [];
//            $operation['field'] = 'oil_consumption';
//            $operation['title'] = '油费-油耗';
//            $operation['before'] = (float)$order->oil_consumption;
//            $operation['after'] = $oil_consumption;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['oil_consumption'] = $oil_consumption;
//        }
        // 油费-单价
//        $oil_unit_price = (float)$post_data['accounting_oil_unit_price'];
//        if((float)$order->oil_unit_price != $oil_unit_price)
//        {
//            $operation = [];
//            $operation['field'] = 'oil_unit_price';
//            $operation['title'] = '油费-单价';
//            $operation['before'] = (float)$order->oil_unit_price;
//            $operation['after'] = $oil_unit_price;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['oil_unit_price'] = $oil_unit_price;
//        }
        // 油费-税点折扣
//        $oil_tax_point = (float)$post_data['accounting_oil_tax_point'];
//        if((float)$order->oil_tax_point != $oil_tax_point)
//        {
//            $operation = [];
//            $operation['field'] = 'oil_tax_point';
//            $operation['title'] = '油费-税费折扣';
//            $operation['before'] = (float)$order->oil_tax_point;
//            $operation['after'] = $oil_tax_point;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['oil_tax_point'] = $oil_tax_point;
//        }
        // 油费-成本
//        $financial_cost_for_oil = round($oil_mileage * $oil_consumption * $oil_unit_price * $oil_tax_point);
//        if((float)$order->financial_cost_for_oil != $financial_cost_for_oil)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_cost_for_oil';
//            $operation['title'] = '油费-成本';
//            $operation['before'] = (float)$order->financial_cost_for_oil;
//            $operation['after'] = $financial_cost_for_oil;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_cost_for_oil'] = $financial_cost_for_oil;
//        }


        // 空放-公里数
//        $empty_mileage = (int)$post_data['accounting_empty_mileage'];
//        if((float)$order->empty_mileage != $empty_mileage)
//        {
//            $operation = [];
//            $operation['field'] = 'empty_mileage';
//            $operation['title'] = '空放-公里数';
//            $operation['before'] = (int)$order->empty_mileage;
//            $operation['after'] = $empty_mileage;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['empty_mileage'] = $empty_mileage;
//        }
        // 空放-油耗
//        $empty_consumption = (float)$post_data['accounting_empty_consumption'];
//        if((float)$order->empty_consumption != $empty_consumption)
//        {
//            $operation = [];
//            $operation['field'] = 'empty_consumption';
//            $operation['title'] = '空放-油耗';
//            $operation['before'] = (float)$order->empty_consumption;
//            $operation['after'] = $empty_consumption;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['empty_consumption'] = $empty_consumption;
//        }
        // 空放-税点折扣
//        $empty_tax_point = (float)$post_data['accounting_empty_tax_point'];
//        if((float)$order->empty_tax_point != $empty_tax_point)
//        {
//            $operation = [];
//            $operation['field'] = 'empty_tax_point';
//            $operation['title'] = '空放-税费折扣';
//            $operation['before'] = (float)$order->empty_tax_point;
//            $operation['after'] = $empty_tax_point;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['empty_tax_point'] = $empty_tax_point;
//        }
        // 空放-成本
//        $financial_cost_for_empty = round($empty_mileage * $empty_consumption * $oil_unit_price * $empty_tax_point);
//        if((float)$order->financial_cost_for_empty != $financial_cost_for_empty)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_cost_for_empty';
//            $operation['title'] = '空放-成本';
//            $operation['before'] = (float)$order->financial_cost_for_empty;
//            $operation['after'] = $financial_cost_for_empty;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_cost_for_empty'] = $financial_cost_for_empty;
//        }


//        // 总气费
//        $financial_fee_for_gas_total = (float)$post_data['accounting_gas_total'];
//        if((float)$order->financial_fee_for_gas_total != $financial_fee_for_gas_total)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_fee_for_gas_total';
//            $operation['title'] = '总气费';
//            $operation['before'] = (float)$order->financial_fee_for_gas_total;
//            $operation['after'] = $financial_fee_for_gas_total;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_fee_for_gas_total'] = $financial_fee_for_gas_total;
//        }
//        // 气费-气卡
//        $financial_fee_for_gas_card = (float)$post_data['accounting_gas_card'];
//        if((float)$order->financial_fee_for_gas_card != $financial_fee_for_gas_card)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_fee_for_gas_card';
//            $operation['title'] = '气费-气卡';
//            $operation['before'] = (float)$order->financial_fee_for_gas_card;
//            $operation['after'] = $financial_fee_for_gas_card;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_fee_for_gas_card'] = $financial_fee_for_gas_card;
//        }
//        // 气费-现金
//        $financial_fee_for_gas_cash = (float)$post_data['accounting_gas_cash'];
//        if((float)$order->financial_fee_for_gas_cash != $financial_fee_for_gas_cash)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_fee_for_gas_cash';
//            $operation['title'] = '气费-现金';
//            $operation['before'] = (float)$order->financial_fee_for_gas_cash;
//            $operation['after'] = $financial_fee_for_gas_cash;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_fee_for_gas_cash'] = $financial_fee_for_gas_cash;
//        }
//        // 气费-公里数
//        $gas_mileage = (int)$post_data['accounting_gas_mileage'];
//        if((float)$order->gas_mileage != $gas_mileage)
//        {
//            $operation = [];
//            $operation['field'] = 'gas_mileage';
//            $operation['title'] = '气费-公里数';
//            $operation['before'] = (int)$order->gas_mileage;
//            $operation['after'] = $gas_mileage;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['gas_mileage'] = $gas_mileage;
//        }
//        // 气费-气耗
//        $gas_consumption = (float)$post_data['accounting_gas_consumption'];
//        if((float)$order->gas_consumption != $gas_consumption)
//        {
//            $operation = [];
//            $operation['field'] = 'gas_consumption';
//            $operation['title'] = '气费-气耗';
//            $operation['before'] = (float)$order->gas_consumption;
//            $operation['after'] = $gas_consumption;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['gas_consumption'] = $gas_consumption;
//        }
//        // 气费-单价
//        $gas_unit_price = (float)$post_data['accounting_gas_unit_price'];
//        if((float)$order->gas_unit_price != $gas_unit_price)
//        {
//            $operation = [];
//            $operation['field'] = 'gas_unit_price';
//            $operation['title'] = '气费-单价';
//            $operation['before'] = (float)$order->gas_unit_price;
//            $operation['after'] = $gas_unit_price;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['gas_unit_price'] = $gas_unit_price;
//        }


        // 路费-ETC
        $financial_fee_for_toll_etc = (float)$post_data['accounting_toll_etc'];
        if((float)$order->financial_fee_for_toll_etc != $financial_fee_for_toll_etc)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_toll_etc';
            $operation['title'] = '路费-ETC';
            $operation['before'] = (float)$order->financial_fee_for_toll_etc;
            $operation['after'] = $financial_fee_for_toll_etc;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_toll_etc'] = $financial_fee_for_toll_etc;
        }
        // 路费-现金
        $financial_fee_for_toll_cash = (float)$post_data['accounting_toll_cash'];
        if((float)$order->financial_fee_for_toll_cash != $financial_fee_for_toll_cash)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_toll_cash';
            $operation['title'] = '路费-现金';
            $operation['before'] = (float)$order->financial_fee_for_toll_cash;
            $operation['after'] = $financial_fee_for_toll_cash;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_toll_cash'] = $financial_fee_for_toll_cash;
        }
        // 路费-税点折扣
//        $toll_tax_point = (float)$post_data['accounting_toll_tax_point'];
//        if((float)$order->toll_tax_point != $toll_tax_point)
//        {
//            $operation = [];
//            $operation['field'] = 'empty_tax_point';
//            $operation['title'] = '路费-税费折扣';
//            $operation['before'] = (float)$order->toll_tax_point;
//            $operation['after'] = $toll_tax_point;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['toll_tax_point'] = $toll_tax_point;
//        }
        // 总路费
//        $financial_fee_for_toll_total = (float)$post_data['accounting_toll_etc'];
//        $financial_fee_for_toll_total = (float)($financial_fee_for_toll_etc + $financial_fee_for_toll_cash);
//        if((float)$order->financial_fee_for_toll_total != $financial_fee_for_toll_total)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_fee_for_toll_total';
//            $operation['title'] = '总路费';
//            $operation['before'] = (float)$order->financial_fee_for_toll_total;
//            $operation['after'] = $financial_fee_for_toll_total;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_fee_for_toll_total'] = $financial_fee_for_toll_total;
//        }
        // 路费成本
//        $financial_cost_for_toll = round((($financial_fee_for_toll_etc + $financial_fee_for_toll_cash) * $toll_tax_point));
//        if((float)$order->financial_cost_for_toll != $financial_cost_for_toll)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_cost_for_toll';
//            $operation['title'] = '路费-成本';
//            $operation['before'] = (float)$order->financial_cost_for_toll;
//            $operation['after'] = $financial_cost_for_toll;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_cost_for_toll'] = $financial_cost_for_toll;
//        }

//


        // 停车费
        $financial_fee_for_parking = (float)$post_data['accounting_parking'];
        if((float)$order->financial_fee_for_parking != $financial_fee_for_parking)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_parking';
            $operation['title'] = '停车费';
            $operation['before'] = (float)$order->financial_fee_for_parking;
            $operation['after'] = $financial_fee_for_parking;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_parking'] = $financial_fee_for_parking;
        }

        // 工资
        $financial_fee_for_salary = (float)$post_data['accounting_salary'];
        if((float)$order->financial_fee_for_salary != $financial_fee_for_salary)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_salary';
            $operation['title'] = '工资';
            $operation['before'] = (float)$order->financial_fee_for_salary;
            $operation['after'] = $financial_fee_for_salary;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_salary'] = $financial_fee_for_salary;
        }
        // 奖金
        $financial_fee_for_bonus = (float)$post_data['accounting_bonus'];
        if((float)$order->financial_fee_for_bonus != $financial_fee_for_bonus)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_bonus';
            $operation['title'] = '奖金';
            $operation['before'] = (float)$order->financial_fee_for_bonus;
            $operation['after'] = $financial_fee_for_bonus;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_bonus'] = $financial_fee_for_bonus;
        }
        // 司机成本
//        $financial_cost_for_driver = round($financial_fee_for_salary + $financial_fee_for_bonus);
//        if((float)$order->financial_cost_for_driver != $financial_cost_for_driver)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_cost_for_driver';
//            $operation['title'] = '司机成本';
//            $operation['before'] = (float)$order->financial_cost_for_driver;
//            $operation['after'] = $financial_cost_for_driver;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_cost_for_driver'] = $financial_cost_for_driver;
//        }

        // 维修费
        $financial_fee_for_repair_cost = (float)$post_data['accounting_repair'];
        if((float)$order->financial_fee_for_repair_cost != $financial_fee_for_repair_cost)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_repair_cost';
            $operation['title'] = '维修费';
            $operation['before'] = (float)$order->financial_fee_for_repair_cost;
            $operation['after'] = $financial_fee_for_repair_cost;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_repair_cost'] = $financial_fee_for_repair_cost;
        }
        // 保养费
        $financial_fee_for_maintenance_cost = (float)$post_data['accounting_maintenance'];
        if((float)$order->financial_fee_for_maintenance_cost != $financial_fee_for_maintenance_cost)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_maintenance_cost';
            $operation['title'] = '保养费';
            $operation['before'] = (float)$order->financial_fee_for_maintenance_cost;
            $operation['after'] = $financial_fee_for_maintenance_cost;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_maintenance_cost'] = $financial_fee_for_maintenance_cost;
        }
        // 审车费
        $financial_fee_for_inspection_cost = (float)$post_data['accounting_inspection'];
        if((float)$order->financial_fee_for_inspection_cost != $financial_fee_for_inspection_cost)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_inspection_cost';
            $operation['title'] = '审车费';
            $operation['before'] = (float)$order->financial_fee_for_inspection_cost;
            $operation['after'] = $financial_fee_for_inspection_cost;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_inspection_cost'] = $financial_fee_for_inspection_cost;
        }
        // 过户费
        $financial_fee_for_transfer_cost = (float)$post_data['accounting_transfer'];
        if((float)$order->financial_fee_for_transfer_cost != $financial_fee_for_transfer_cost)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_transfer_cost';
            $operation['title'] = '过户费';
            $operation['before'] = (float)$order->financial_fee_for_transfer_cost;
            $operation['after'] = $financial_fee_for_transfer_cost;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_transfer_cost'] = $financial_fee_for_transfer_cost;
        }
        // 保险费
        $financial_fee_for_insurance_cost = (float)$post_data['accounting_insurance'];
        if((float)$order->financial_fee_for_insurance_cost != $financial_fee_for_insurance_cost)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_insurance_cost';
            $operation['title'] = '保险费';
            $operation['before'] = (float)$order->financial_fee_for_insurance_cost;
            $operation['after'] = $financial_fee_for_insurance_cost;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_insurance_cost'] = $financial_fee_for_insurance_cost;
        }

        // 尿素费
        $financial_fee_for_urea_cost = (float)$post_data['accounting_urea'];
        if((float)$order->financial_fee_for_urea_cost != $financial_fee_for_urea_cost)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_urea_cost';
            $operation['title'] = '尿素费';
            $operation['before'] = (float)$order->financial_fee_for_urea_cost;
            $operation['after'] = $financial_fee_for_urea_cost;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_urea_cost'] = $financial_fee_for_urea_cost;
        }

        // 贷款费用
        $financial_fee_for_loan_cost = (float)$post_data['accounting_loan'];
        if((float)$order->financial_fee_for_loan_cost != $financial_fee_for_loan_cost)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_loan_cost';
            $operation['title'] = '贷款费用';
            $operation['before'] = (float)$order->financial_fee_for_loan_cost;
            $operation['after'] = $financial_fee_for_loan_cost;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_loan_cost'] = $financial_fee_for_loan_cost;
        }
        // 租金费用
        $financial_fee_for_rent_cost = (float)$post_data['accounting_rent'];
        if((float)$order->financial_fee_for_rent_cost != $financial_fee_for_rent_cost)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_loan_cost';
            $operation['title'] = '租金费用';
            $operation['before'] = (float)$order->financial_fee_for_rent_cost;
            $operation['after'] = $financial_fee_for_rent_cost;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_rent_cost'] = $financial_fee_for_rent_cost;
        }
        // 管理费
        $financial_fee_for_administrative = (float)$post_data['accounting_administrative'];
        if((float)$order->financial_fee_for_administrative != $financial_fee_for_administrative)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_administrative';
            $operation['title'] = '管理费';
            $operation['before'] = (float)$order->financial_fee_for_administrative;
            $operation['after'] = $financial_fee_for_administrative;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_administrative'] = $financial_fee_for_administrative;
        }
        // 其他费用
//        $financial_fee_for_others = (float)$post_data['accounting_others'];
//        if((float)$order->financial_fee_for_others != $financial_fee_for_others)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_fee_for_others';
//            $operation['title'] = '其他费用';
//            $operation['before'] = (float)$order->financial_fee_for_others;
//            $operation['after'] = $financial_fee_for_others;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_fee_for_others'] = $financial_fee_for_others;
//        }
        // 其他成本
//        $financial_cost_for_others = round($financial_fee_for_parking
//            + $financial_fee_for_repair_cost
//            + $financial_fee_for_maintenance_cost
//            + $financial_fee_for_inspection_cost
//            + $financial_fee_for_transfer_cost
//            + $financial_fee_for_insurance_cost
//            + $financial_fee_for_urea_cost
//            + $financial_fee_for_loan_cost
//            + $financial_fee_for_rent_cost
//            + $financial_fee_for_administrative
//            + $financial_fee_for_others);
//        if((float)$order->financial_cost_for_others != $financial_cost_for_others)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_cost_for_others';
//            $operation['title'] = '其他成本';
//            $operation['before'] = (float)$order->financial_cost_for_others;
//            $operation['after'] = $financial_cost_for_others;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_cost_for_others'] = $financial_cost_for_others;
//        }
        // 总成本
//        $financial_cost_total = round($financial_cost_for_invoice
//        + $financial_cost_for_oil
//            + $financial_cost_for_empty
//            + $financial_cost_for_toll
//            + $financial_cost_for_driver
//            + $financial_cost_for_others
//            + $financial_fee_for_information);
//        if((float)$order->financial_cost_total != $financial_cost_total)
//        {
//            $operation = [];
//            $operation['field'] = 'financial_cost_total';
//            $operation['title'] = '总成本';
//            $operation['before'] = (float)$order->financial_cost_total;
//            $operation['after'] = $financial_cost_total;
//            $operation_record_data[] = $operation;
//
//            $order_update_date['financial_cost_total'] = $financial_cost_total;
//        }

        // 订单扣款
        $financial_deduction_total = (float)$post_data['accounting_deduction'];
        if((float)$order->financial_deduction_total != $financial_deduction_total)
        {
            $operation = [];
            $operation['field'] = 'financial_deduction_total';
            $operation['title'] = '订单扣款';
            $operation['before'] = (float)$order->financial_deduction_total;
            $operation['after'] = $financial_deduction_total;
            $operation_record_data[] = $operation;

            $order_update_date['financial_deduction_total'] = $financial_deduction_total;
        }
        // 司机罚款
        $financial_fine_total = (float)$post_data['accounting_fine'];
        if((float)$order->financial_fine_total != $financial_fine_total)
        {
            $operation = [];
            $operation['field'] = 'financial_fine_total';
            $operation['title'] = '司机罚款';
            $operation['before'] = (float)$order->financial_fine_total;
            $operation['after'] = $financial_fine_total;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fine_total'] = $financial_fine_total;
        }

        // 费用备注
        $financial_description = trim($post_data['accounting_description']);
        if((empty($order->financial_description) && !empty($financial_description)) || (!empty($order->financial_description) && (trim($order->financial_description) != $financial_description)))
        {
            $operation = [];
            $operation['field'] = 'financial_description';
            $operation['title'] = '费用备注';
            $operation['before'] = $order->financial_description;
            $operation['after'] = $financial_description;
            $operation_record_data[] = $operation;

            $order_update_date['financial_description'] = $financial_description;
        }



        $record_data["operate_category"] = 1;
        $record_data["operate_type"] = 81;
        $record_data["client_id"] = $order->client_id;
        $record_data["project_id"] = $order->project_id;
        $record_data["order_id"] = $operate_id;
        $record_data["creator_id"] = $me->id;
        $record_data["company_id"] = $me->company_id;
        $record_data["department_id"] = $me->department_id;
        $record_data["team_id"] = $me->team_id;
//        $record_data["custom_date"] = $fee_datetime;
//        $record_data["custom_datetime"] = $fee_datetime;
        $record_data["content"] = json_encode($operation_record_data);




        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $order = WL_Common_Order::lockForUpdate()->find($operate_id);
            $bool_order = $order->fill($order_update_date)->save();
            if(!$bool_order) throw new Exception("WL_Common_Order--update--fail");

            $order->financial_cost_total = ($order->financial_cost_for_invoice
                + $order->financial_cost_for_fuel
                + $order->financial_cost_for_toll
                + $order->financial_cost_for_driver
                + $order->financial_cost_for_vehicle
                + $order->financial_cost_for_others
            );
            $bool = $order->save();
            if(!$bool) throw new Exception("WL_Common_Order--update--fail");

            $order_operation_record = new WL_Common_Order_Operation_Record;
            $bool_oor = $order_operation_record->fill($record_data)->save();
            if($bool_oor)
            {
                $order->last_operation_datetime = $datetime;
                $order->last_operation_date = $datetime;
            }
            else throw new Exception("WL_Common_Order_Operation_Record--insert--fail");


            DB::commit();
            return response_success(['order'=>$order]);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }
    // 【工单】保存数据
    public function o1__order__item_financial__one_click_calculation($post_data)
    {
        $messages = [
            'operate.required' => 'operate.required.',
//            'fee-title.required' => '请输入名目！',
//            'fee-amount.required' => '请输入金额！',
//            'fee-datetime.required' => '请输入时间！',
//            'name.unique' => '该部门号已存在！',
        ];
        $v = Validator::make($post_data, [
            'operate' => 'required',
//            'fee-title' => 'required',
//            'fee-amount' => 'required',
//            'fee-datetime' => 'required',
//            'name' => 'required|unique:dk_department,name',
        ], $messages);
        if ($v->fails())
        {
            $messages = $v->errors();
            return response_error([],$messages->first());
        }

        $this->get_me();
        $me = $this->me;

//        if(!in_array($me->user_category,[0,1,11,19])) return response_error([],"你没有操作权限！");


        $operate = $post_data["operate"];
        if($operate != 'order--item-financial--one-click-calculation') return response_error([],"参数【operate】有误！");
        $item_id = $post_data["item_id"];
        if(intval($item_id) !== 0 && !$item_id) return response_error([],"参数[ID]有误！");


        $order = WL_Common_Order::withTrashed()->with([])->find($item_id);
        if(!$order) return response_error([],"【订单】不存在警告，请刷新页面重试！");


        $fee_calculation = [];
        $fee_calculation['financial_receipt_total'] = 0;

        $fee_calculation['financial_fee_total'] = 0;
        $fee_calculation['financial_fee_for_oil_total'] = 0;
        $fee_calculation['financial_fee_for_oil_cash'] = 0;
        $fee_calculation['financial_fee_for_oil_card'] = 0;
        $fee_calculation['financial_fee_for_gas_total'] = 0;
        $fee_calculation['financial_fee_for_gas_cash'] = 0;
        $fee_calculation['financial_fee_for_gas_card'] = 0;
        $fee_calculation['financial_fee_for_toll_total'] = 0;
        $fee_calculation['financial_fee_for_toll_cash'] = 0;
        $fee_calculation['financial_fee_for_toll_etc'] = 0;
        $fee_calculation['financial_fee_for_parking'] = 0;
        $fee_calculation['financial_fee_for_salary'] = 0;
        $fee_calculation['financial_fee_for_bonus'] = 0;
        $fee_calculation['financial_fee_for_information'] = 0;
        $fee_calculation['financial_fee_for_administrative'] = 0;
        $fee_calculation['financial_fee_for_shipping_cost'] = 0;
        $fee_calculation['financial_fee_for_urea_cost'] = 0;
        $fee_calculation['financial_fee_for_repair_cost'] = 0;
        $fee_calculation['financial_fee_for_maintenance_cost'] = 0;
        $fee_calculation['financial_fee_for_inspection_cost'] = 0;
        $fee_calculation['financial_fee_for_transfer_cost'] = 0;
        $fee_calculation['financial_fee_for_insurance_cost'] = 0;
        $fee_calculation['financial_fee_for_loan_cost'] = 0;
        $fee_calculation['financial_fee_for_invoice_total'] = 0;
        $fee_calculation['financial_fee_for_others'] = 0;

        $fee_calculation['financial_deduction_total'] = 0;
        $fee_calculation['financial_fine_total'] = 0;

        $fee_list = WL_Common_Fee::select('fee_category','fee_type','fee_title','fee_title_num','fee_amount')
            ->where('order_id',$item_id)
            ->get();
        if(count($fee_list) > 0)
        {

            foreach($fee_list as $k => $v)
            {
                $fee_type = $v->fee_type;
                $fee_amount = $v->fee_amount;
                $fee_title_num = $v->fee_title_num;

                if($fee_type == 1)
                {
                    $fee_calculation['financial_receipt_total'] += $v->fee_amount;
                }
                else if($fee_type == 99)
                {
                    $fee_calculation['financial_fee_total'] += $fee_amount;
                    if($fee_title_num == 1)
                    {
                        $fee_calculation['financial_fee_for_oil_total'] += $fee_amount;
                        $fee_calculation['financial_fee_for_oil_cash'] += $fee_amount;
                    }
                    else if($fee_title_num == 2)
                    {
                        $fee_calculation['financial_fee_for_oil_total'] += $fee_amount;
                        $fee_calculation['financial_fee_for_oil_card'] += $fee_amount;
                    }
                    else if($fee_title_num == 11)
                    {
                        $fee_calculation['financial_fee_for_gas_total'] += $fee_amount;
                        $fee_calculation['financial_fee_for_gas_cash'] += $fee_amount;
                    }
                    else if($fee_title_num == 12)
                    {
                        $fee_calculation['financial_fee_for_gas_total'] += $fee_amount;
                        $fee_calculation['financial_fee_for_gas_card'] += $fee_amount;
                    }
                    else if($fee_title_num == 13)
                    {
                        $fee_calculation['financial_fee_for_gas_total'] += $fee_amount;
                        $fee_calculation['financial_fee_for_gas_card'] += $fee_amount;
                    }
                    else if($fee_title_num == 14)
                    {
                        $fee_calculation['financial_fee_for_gas_total'] += $fee_amount;
                        $fee_calculation['financial_fee_for_gas_card'] += $fee_amount;
                    }
                    else if($fee_title_num == 21)
                    {
                        $fee_calculation['financial_fee_for_toll_total'] += $fee_amount;
                        $fee_calculation['financial_fee_for_toll_cash'] += $fee_amount;
                    }
                    else if($fee_title_num == 22)
                    {
                        $fee_calculation['financial_fee_for_toll_total'] += $fee_amount;
                        $fee_calculation['financial_fee_for_toll_etc'] += $fee_amount;
                    }
                    else if($fee_title_num == 31)
                    {
                        $fee_calculation['financial_fee_for_parking'] += $fee_amount;
                    }
                    else if($fee_title_num == 32)
                    {
                        $fee_calculation['financial_fee_for_shipping_cost'] += $fee_amount;
                    }
                    else if($fee_title_num == 41)
                    {
                        $fee_calculation['financial_fee_for_urea_cost'] += $fee_amount;
                    }
                    else if($fee_title_num == 61)
                    {
                        $fee_calculation['financial_fee_for_repair_cost'] += $fee_amount;
                    }
                    else if($fee_title_num == 62)
                    {
                        $fee_calculation['financial_fee_for_maintenance_cost'] += $fee_amount;
                    }
                    else if($fee_title_num == 63)
                    {
                        $fee_calculation['financial_fee_for_inspection_cost'] += $fee_amount;
                    }
                    else if($fee_title_num == 64)
                    {
                        $fee_calculation['financial_fee_for_transfer_cost'] += $fee_amount;
                    }
                    else if($fee_title_num == 65)
                    {
                        $fee_calculation['financial_fee_for_insurance_cost'] += $fee_amount;
                    }
                    else if($fee_title_num == 71)
                    {
                        $fee_calculation['financial_fee_for_loan_cost'] += $fee_amount;
                    }
                    else if($fee_title_num == 81)
                    {
                        $fee_calculation['financial_fee_for_salary'] += $fee_amount;
                    }
                    else if($fee_title_num == 82)
                    {
                        $fee_calculation['financial_fee_for_bonus'] += $fee_amount;
                    }
                    else if($fee_title_num == 91)
                    {
                        $fee_calculation['financial_fee_for_information'] += $fee_amount;
                    }
                    else if($fee_title_num == 92)
                    {
                        $fee_calculation['financial_fee_for_administrative'] += $fee_amount;
                    }
                    else if($fee_title_num == 96)
                    {
                        $fee_calculation['financial_fee_for_invoice_total'] += $fee_amount;
                    }
                    else if($fee_title_num == 99)
                    {
                        $fee_calculation['financial_fee_for_others'] += $fee_amount;
                    }
                }
                else if($fee_type == 101)
                {
                    $fee_calculation['financial_deduction_total'] += $fee_amount;
                }
                else if($fee_type == 111)
                {
                    $fee_calculation['financial_fine_total'] += $fee_amount;
                }
            }
        }
        else return response_error([],"该订单没有费用记录！");



        $timestamp = time();
        $datetime = date('Y-m-d H:i:s', $timestamp);


        $order_update_date = [];
        $operation_record_data = [];

        // 操作
        if(true)
        {
            $operation = [];
            $operation['operation'] = 'item_financial__one_click_calculation';
            $operation['field'] = '';
            $operation['title'] = '操作';
            $operation['before'] = '';
            $operation['after'] = '一键核算';
            $operation_record_data[] = $operation;
        }
        // 时间
//        $accounting_datetime = $post_data['accounting-datetime'];
//        if(!empty($accounting_datetime))
//        {
//            $operation = [];
//            $operation['field'] = 'accounting_datetime';
//            $operation['title'] = '时间';
//            $operation['before'] = '';
//            $operation['after'] = $accounting_datetime;
//            $operation_record_data[] = $operation;
//        }


        // 总油费
        $financial_fee_for_oil_total = (float)$fee_calculation['financial_fee_for_oil_total'];
        if((float)$order->financial_fee_for_oil_total != $financial_fee_for_oil_total)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_oil_total';
            $operation['title'] = '总油费';
            $operation['before'] = (float)$order->financial_fee_for_oil_total;
            $operation['after'] = $financial_fee_for_oil_total;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_oil_total'] = $financial_fee_for_oil_total;
        }
        // 油费-油卡
        $financial_fee_for_oil_card = (float)$fee_calculation['financial_fee_for_oil_card'];
        if((float)$order->financial_fee_for_oil_card != $financial_fee_for_oil_card)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_oil_card';
            $operation['title'] = '油费-油卡';
            $operation['before'] = (float)$order->financial_fee_for_oil_card;
            $operation['after'] = $financial_fee_for_oil_card;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_oil_card'] = $financial_fee_for_oil_card;
        }
        // 油费-现金
        $financial_fee_for_oil_cash = (float)$fee_calculation['financial_fee_for_oil_cash'];
        if((float)$order->financial_fee_for_oil_cash != $financial_fee_for_oil_cash)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_oil_cash';
            $operation['title'] = '油费-现金';
            $operation['before'] = (float)$order->financial_fee_for_oil_cash;
            $operation['after'] = $financial_fee_for_oil_cash;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_oil_cash'] = $financial_fee_for_oil_cash;
        }


        // 总气费
        $financial_fee_for_gas_total = (float)$fee_calculation['financial_fee_for_gas_total'];
        if((float)$order->financial_fee_for_gas_total != $financial_fee_for_gas_total)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_gas_total';
            $operation['title'] = '总气费';
            $operation['before'] = (float)$order->financial_fee_for_gas_total;
            $operation['after'] = $financial_fee_for_gas_total;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_gas_total'] = $financial_fee_for_gas_total;
        }
        // 气费-气卡
        $financial_fee_for_gas_card = (float)$fee_calculation['financial_fee_for_gas_card'];
        if((float)$order->financial_fee_for_gas_card != $financial_fee_for_gas_card)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_gas_card';
            $operation['title'] = '气费-气卡';
            $operation['before'] = (float)$order->financial_fee_for_gas_card;
            $operation['after'] = $financial_fee_for_gas_card;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_gas_card'] = $financial_fee_for_gas_card;
        }
        // 气费-现金
        $financial_fee_for_gas_cash = (float)$fee_calculation['financial_fee_for_gas_cash'];
        if((float)$order->financial_fee_for_gas_cash != $financial_fee_for_gas_cash)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_gas_cash';
            $operation['title'] = '气费-现金';
            $operation['before'] = (float)$order->financial_fee_for_gas_cash;
            $operation['after'] = $financial_fee_for_gas_cash;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_gas_cash'] = $financial_fee_for_gas_cash;
        }


        // 路费-ETC
        $financial_fee_for_toll_etc = (float)$fee_calculation['financial_fee_for_toll_etc'];
        if((float)$order->financial_fee_for_toll_etc != $financial_fee_for_toll_etc)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_toll_etc';
            $operation['title'] = '路费-ETC';
            $operation['before'] = (float)$order->financial_fee_for_toll_etc;
            $operation['after'] = $financial_fee_for_toll_etc;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_toll_etc'] = $financial_fee_for_toll_etc;
        }
        // 路费-现金
        $financial_fee_for_toll_cash = (float)$fee_calculation['financial_fee_for_toll_cash'];
        if((float)$order->financial_fee_for_toll_cash != $financial_fee_for_toll_cash)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_toll_cash';
            $operation['title'] = '路费-现金';
            $operation['before'] = (float)$order->financial_fee_for_toll_cash;
            $operation['after'] = $financial_fee_for_toll_cash;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_toll_cash'] = $financial_fee_for_toll_cash;
        }
        // 停车费
        $financial_fee_for_parking = (float)$fee_calculation['financial_fee_for_parking'];
        if((float)$order->financial_fee_for_parking != $financial_fee_for_parking)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_parking';
            $operation['title'] = '停车费';
            $operation['before'] = (float)$order->financial_fee_for_parking;
            $operation['after'] = $financial_fee_for_parking;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_parking'] = $financial_fee_for_parking;
        }
        // 工资
        $financial_fee_for_salary = (float)$fee_calculation['financial_fee_for_salary'];
        if((float)$order->financial_fee_for_salary != $financial_fee_for_salary)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_salary';
            $operation['title'] = '工资';
            $operation['before'] = (float)$order->financial_fee_for_salary;
            $operation['after'] = $financial_fee_for_salary;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_salary'] = $financial_fee_for_salary;
        }
        // 奖金
        $financial_fee_for_bonus = (float)$fee_calculation['financial_fee_for_bonus'];
        if((float)$order->financial_fee_for_bonus != $financial_fee_for_bonus)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_bonus';
            $operation['title'] = '奖金';
            $operation['before'] = (float)$order->financial_fee_for_bonus;
            $operation['after'] = $financial_fee_for_bonus;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_bonus'] = $financial_fee_for_bonus;
        }
        // 维修费
        $financial_fee_for_repair_cost = (float)$fee_calculation['financial_fee_for_repair_cost'];
        if((float)$order->financial_fee_for_repair_cost != $financial_fee_for_repair_cost)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_repair_cost';
            $operation['title'] = '维修费';
            $operation['before'] = (float)$order->financial_fee_for_repair_cost;
            $operation['after'] = $financial_fee_for_repair_cost;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_repair_cost'] = $financial_fee_for_repair_cost;
        }
        // 保养费
        $financial_fee_for_maintenance_cost = (float)$fee_calculation['financial_fee_for_maintenance_cost'];
        if((float)$order->financial_fee_for_maintenance_cost != $financial_fee_for_maintenance_cost)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_maintenance_cost';
            $operation['title'] = '保养费';
            $operation['before'] = (float)$order->financial_fee_for_maintenance_cost;
            $operation['after'] = $financial_fee_for_maintenance_cost;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_maintenance_cost'] = $financial_fee_for_maintenance_cost;
        }
        // 审车费
        $financial_fee_for_inspection_cost = (float)$fee_calculation['financial_fee_for_inspection_cost'];
        if((float)$order->financial_fee_for_inspection_cost != $financial_fee_for_inspection_cost)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_inspection_cost';
            $operation['title'] = '审车费';
            $operation['before'] = (float)$order->financial_fee_for_inspection_cost;
            $operation['after'] = $financial_fee_for_inspection_cost;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_inspection_cost'] = $financial_fee_for_inspection_cost;
        }
        // 过户费
        $financial_fee_for_transfer_cost = (float)$fee_calculation['financial_fee_for_transfer_cost'];
        if((float)$order->financial_fee_for_transfer_cost != $financial_fee_for_transfer_cost)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_transfer_cost';
            $operation['title'] = '过户费';
            $operation['before'] = (float)$order->financial_fee_for_transfer_cost;
            $operation['after'] = $financial_fee_for_transfer_cost;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_transfer_cost'] = $financial_fee_for_transfer_cost;
        }
        // 保险费
        $financial_fee_for_insurance_cost = (float)$fee_calculation['financial_fee_for_insurance_cost'];
        if((float)$order->financial_fee_for_insurance_cost != $financial_fee_for_insurance_cost)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_insurance_cost';
            $operation['title'] = '保险费';
            $operation['before'] = (float)$order->financial_fee_for_insurance_cost;
            $operation['after'] = $financial_fee_for_insurance_cost;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_insurance_cost'] = $financial_fee_for_insurance_cost;
        }
        // 贷款费用
        $financial_fee_for_loan_cost = (float)$fee_calculation['financial_fee_for_loan_cost'];
        if((float)$order->financial_fee_for_loan_cost != $financial_fee_for_loan_cost)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_loan_cost';
            $operation['title'] = '贷款费用';
            $operation['before'] = (float)$order->financial_fee_for_loan_cost;
            $operation['after'] = $financial_fee_for_loan_cost;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_loan_cost'] = $financial_fee_for_loan_cost;
        }
        // 信息费
        $financial_fee_for_information = (float)$fee_calculation['financial_fee_for_information'];
        if($financial_fee_for_information > 0)
        {
            if((float)$order->financial_fee_for_information != $financial_fee_for_information)
            {
                $operation = [];
                $operation['field'] = 'financial_fee_for_information';
                $operation['title'] = '信息费';
                $operation['before'] = (float)$order->financial_fee_for_information;
                $operation['after'] = $financial_fee_for_information;
                $operation_record_data[] = $operation;

                $order_update_date['financial_fee_for_information'] = $financial_fee_for_information;
            }
        }
        // 管理费
        $financial_fee_for_administrative = (float)$fee_calculation['financial_fee_for_administrative'];
        if((float)$order->financial_fee_for_administrative != $financial_fee_for_administrative)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_administrative';
            $operation['title'] = '管理费';
            $operation['before'] = (float)$order->financial_fee_for_administrative;
            $operation['after'] = $financial_fee_for_administrative;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_administrative'] = $financial_fee_for_administrative;
        }
        // 开票费
        $financial_fee_for_invoice_total = (float)$fee_calculation['financial_fee_for_invoice_total'];
        if((float)$order->financial_fee_for_invoice_total != $financial_fee_for_invoice_total)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_invoice_total';
            $operation['title'] = '开票费';
            $operation['before'] = (float)$order->financial_fee_for_invoice_total;
            $operation['after'] = $financial_fee_for_invoice_total;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_invoice_total'] = $financial_fee_for_invoice_total;
        }
        // 其他费用
        $financial_fee_for_others = (float)$fee_calculation['financial_fee_for_others'];
        if((float)$order->financial_fee_for_others != $financial_fee_for_others)
        {
            $operation = [];
            $operation['field'] = 'financial_fee_for_others';
            $operation['title'] = '其他费用';
            $operation['before'] = (float)$order->financial_fee_for_others;
            $operation['after'] = $financial_fee_for_others;
            $operation_record_data[] = $operation;

            $order_update_date['financial_fee_for_others'] = $financial_fee_for_others;
        }



        $record_data["operate_category"] = 1;
        $record_data["operate_type"] = 91;
        $record_data["client_id"] = $order->client_id;
        $record_data["project_id"] = $order->project_id;
        $record_data["order_id"] = $item_id;
        $record_data["creator_id"] = $me->id;
        $record_data["company_id"] = $me->company_id;
        $record_data["department_id"] = $me->department_id;
        $record_data["team_id"] = $me->team_id;
//        $record_data["custom_date"] = $fee_datetime;
//        $record_data["custom_datetime"] = $fee_datetime;
        $record_data["content"] = json_encode($operation_record_data);




        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $order = WL_Common_Order::lockForUpdate()->find($item_id);
            $bool_order = $order->fill($order_update_date)->save();
            if(!$bool_order) throw new Exception("WL_Common_Order--update--fail");

            $order_operation_record = new WL_Common_Order_Operation_Record;
            $bool_oor = $order_operation_record->fill($record_data)->save();
            if($bool_oor)
            {
                $order->last_operation_datetime = $datetime;
                $order->last_operation_date = $datetime;
            }
            else throw new Exception("WL_Common_Order_Operation_Record--insert--fail");


            DB::commit();
            return response_success(['order'=>$order,'操作成功！']);
        }
        catch (Exception $e)
        {
            DB::rollback();
            $msg = '操作失败，请重试！';
            $msg = $e->getMessage();
//            exit($e->getMessage());
            return response_fail([],$msg);
        }

    }




}