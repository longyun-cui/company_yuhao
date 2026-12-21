{{--添加-行程-信息--}}
<div class="modal fade modal-wrapper" id="modal--for--order--item-financial-accounting-set">
    <div class="col-md-10 col-md-offset-1 margin-top-32px margin-bottom-64px bg-white">


        <div class="box- box-info- form-container form-box">

            <div class="box-header with-border margin-top-16px">
                <h3 class="box-title">
                    <span class="">财务核算</span>
                    <span class="id-title"></span>
                </h3>
                <div class="box-tools pull-right">
                </div>
            </div>

            <form action="" method="post" class="form-horizontal form-bordered  form--for--accounting" id="form--for--order--item-financial-accounting-set">
                <div class="box-body">

                    {{ csrf_field() }}
                    <input readonly type="hidden" name="operate[type]" value="edit" data-default="edit">
                    <input readonly type="hidden" name="operate[id]">
                    <input readonly type="hidden" name="operate[item_category]" value="order" data-default="order">
                    <input readonly type="hidden" name="operate[item_type]" value="accounting" data-default="accounting">


                    {{--基本--}}
                    <div class="form-group">
                        <label class="control-label col-md-1 clear-left">财务核算</label>
                        <div class="col-md-11">
                            <table class="table margin-bottom-8px">
                                <tbody>
                                <tr>
                                    <th>运费(收)</th>
                                    <th>油卡(收)</th>
                                    <th>串点费(收)</th>
                                    <th>开票成本(支)</th>
                                    <th>信息费(支)</th>
                                    <th>燃料费(支)</th>
                                    <th>过路费(支)</th>
                                    <th>驾驶费(支)</th>
                                    <th>车损费(支)</th>
                                    <th>其他费用(收)</th>
                                </tr>
                                <tr>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_freight_amount" placeholder="运费" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_freight_oil_card" placeholder="油卡" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_freight_extra_amount" placeholder="串点费" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_cost_invoice" placeholder="开票成本" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_information" placeholder="信息费" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_cost_fuel" placeholder="燃料费" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_cost_toll" placeholder="过路费" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_cost_driver" placeholder="驾驶费" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_cost_vehicle" placeholder="车损费" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_cost_others" placeholder="其他费用" />
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </div>

                        <label class="control-label col-md-1 clear-left">外请车费</label>
                        <div class="col-md-11 ">
                            <table class="table margin-bottom-8px">
                                <tbody>
                                <tr>
                                    <th>外请车费</th>
                                </tr>
                                <tr>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_external_car_price" placeholder="外请车费" />
                                    </td>
                                </tbody>
                            </table>
                        </div>

                        <label class="control-label col-md-1 clear-left">开票费用</label>
                        <div class="col-md-11 ">
                            <table class="table margin-bottom-8px">
                                <tbody>
                                <tr>
                                    <th>开票额</th>
                                    <th>开票点</th>
                                </tr>
                                <tr>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_fee_invoice_amount" placeholder="开票额" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_fee_invoice_point" placeholder="开票点" />
                                    </td>
                                </tbody>
                            </table>
                        </div>

                        <label class="control-label col-md-1 clear-left">燃料费用</label>
                        <div class="col-md-11 ">
                            <table class="table margin-bottom-8px">
                                <tbody>
                                <tr>
                                    <th>燃料单价</th>
                                    <th>单位耗量</th>
                                    <th>里程</th>
                                </tr>
                                <tr>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_fuel_unit_price" placeholder="燃料单价" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_fuel_consumption" placeholder="单位耗量" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_fuel_mileage" placeholder="里程" />
                                    </td>
                                </tbody>
                            </table>
                        </div>

                        <label class="control-label col-md-1 clear-left">过路费用</label>
                        <div class="col-md-11 ">
                            <table class="table margin-bottom-8px">
                                <tbody>
                                <tr>
                                    <th>ETC</th>
                                    <th>现金</th>
                                    <th>停车费</th>
                                </tr>
                                <tr>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_toll_etc" placeholder="ETC" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_toll_cash" placeholder="现金" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_parking" placeholder="停车费" />
                                    </td>
                                </tbody>
                            </table>
                        </div>

                        <label class="control-label col-md-1 clear-left">司机费用</label>
                        <div class="col-md-11 ">
                            <table class="table margin-bottom-8px">
                                <tbody>
                                <tr>
                                    <th>工资</th>
                                    <th>奖金</th>
                                </tr>
                                <tr>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_salary" placeholder="工资" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_bonus" placeholder="奖金" />
                                    </td>
                                </tbody>
                            </table>
                        </div>

                        <label class="control-label col-md-1 clear-left">车辆费用</label>
                        <div class="col-md-11 ">
                            <table class="table margin-bottom-8px">
                                <tbody>
                                <tr>
                                    <th>维修费用</th>
                                    <th>保养费用</th>
                                    <th>审车费用</th>
                                    <th>过户费用</th>
                                    <th>保险费用</th>
                                    <th>贷款费用</th>
                                    <th>租金费用</th>
                                    <th>管理费用</th>
                                    <th>尿素费用</th>
                                </tr>
                                <tr>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_repair" placeholder="维修费用" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_maintenance" placeholder="保养费用" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_inspection" placeholder="审车费用" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_transfer" placeholder="过户费用" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_insurance" placeholder="保险费用" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_loan" placeholder="贷款费用" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_rent" placeholder="租金费用" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_administrative" placeholder="管理费用" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_urea" placeholder="尿素费用" />
                                    </td>
                                </tbody>
                            </table>
                        </div>


                        <label class="control-label col-md-1 clear-left">扣款&罚款</label>
                        <div class="col-md-11 ">
                            <table class="table margin-bottom-8px">
                                <tbody>
                                <tr>
                                    <th>订单扣款</th>
                                    <th>司机罚款</th>
                                </tr>
                                <tr>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_deduction" placeholder="订单扣款" />
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="accounting_fine" placeholder="司机罚款" />
                                    </td>
                                </tbody>
                            </table>
                        </div>


                    </div>

                    {{--备注--}}
                    <div class="form-group">
                        <label class="control-label col-md-1">备注</label>
                        <div class="col-md-11 ">
                            <textarea class="form-control" name="accounting_description" rows="3" cols="100%"></textarea>
                        </div>
                    </div>


                </div>
            </form>

            <div class="box-footer">
                <div class="row">
                    <div class="col-md-8 col-md-offset-1">
                        <button type="button" class="btn btn-success"
                                id="item-submit--for--order--item-financial-accounting-set">
                            <i class="fa fa-check"></i> 提交
                        </button>
                        <button type="button" class="btn btn-default modal-cancel">取消</button>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>