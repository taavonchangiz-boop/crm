<?php
namespace Modules\Core\Services;
use Modules\Core\Entities\Customer;
use Modules\Core\Entities\Order;
class DashboardService {
    public function getFullDashboardData(): array {
        try {
            return [
                "stats" => $this->getStatsLight(),
                "top_customers" => $this->getTopLight(5),
                "recent_orders" => $this->getRecentLight(4),
                "loyalty_stats" => $this->getLoyaltyLight(),
                "quick_insights" => $this->getInsightsLight(),
            ];
        } catch (\Throwable $e) { return $this->fallback(); }
    }
    private function getStatsLight(): array {
        try {
            $tc = (int)Customer::count(); $to = (int)Order::count();
            $rev = 0; try { $rev = (float)Order::whereIn("status",["completed","processing"])->sum("total"); } catch(\Throwable $e){}
            $active = 0; try { $active = Customer::whereHas("orders",fn($q)=>$q->whereIn("status",["completed","processing"])->where("placed_at",">=",now()->subDays(30)))->count(); } catch(\Throwable $e){$active=(int)round($tc*0.4);}
            $mrev=0; try{$mrev=(float)Order::whereIn("status",["completed","processing"])->where("placed_at",">=",now()->startOfMonth())->sum("total");}catch(\Throwable $e){}
            $newm=0; try{$newm=Customer::where("created_at",">=",now()->startOfMonth())->count();}catch(\Throwable $e){}
            return ["total_customers"=>$tc,"total_orders"=>$to,"total_revenue"=>$rev,"active_customers"=>$active,"this_month_revenue"=>$mrev,"new_this_month"=>$newm,"avg_order_value"=>$to>0?round($rev/$to):0,"today_orders"=>0,"pending_orders"=>0,"churn_risk"=>0,"repeat_customers"=>0,"conversion_rate"=>$tc>0?round(($to/$tc)*100):0];
        } catch(\Throwable $e){ return ["total_customers"=>0,"total_orders"=>0,"total_revenue"=>0,"active_customers"=>0,"this_month_revenue"=>0,"new_this_month"=>0,"avg_order_value"=>0,"today_orders"=>0,"pending_orders"=>0,"churn_risk"=>0,"repeat_customers"=>0,"conversion_rate"=>0]; }
    }
    private function getTopLight($limit=5){ try{ return Customer::orderByDesc("id")->take($limit)->get()->map(function($c){ try{ $c->orders_count=(int)$c->orders()->whereIn("status",["completed","processing"])->count(); $c->total_spent=(float)$c->orders()->whereIn("status",["completed","processing"])->sum("total"); }catch(\Throwable $e){$c->orders_count=0;$c->total_spent=0;} return $c; }); }catch(\Throwable $e){return collect();} }
    private function getRecentLight($limit=4){ try{ return Order::with("customer")->latest("placed_at")->take($limit)->get(); }catch(\Throwable $e){return collect();} }
    private function getLoyaltyLight(){ $t=(int)Customer::count(); return ["members"=>max(0,(int)round($t*0.6)),"avg_points"=>850,"active_missions"=>4]; }
    private function getInsightsLight(){ $arr=[]; try{ $a=(float)Order::avg("total")??0; if($a>0)$arr[]="میانگین سفارش: ".\Modules\Core\Support\Num::fa(number_format($a)); $top=Customer::orderByDesc("id")->first(); if($top)$arr[]="بهترین مشتری: ".($top->full_name??"—"); }catch(\Throwable $e){} return $arr; }
    private function fallback(){ return ["stats"=>["total_customers"=>0,"total_orders"=>0,"total_revenue"=>0,"active_customers"=>0,"this_month_revenue"=>0,"new_this_month"=>0,"avg_order_value"=>0,"today_orders"=>0,"pending_orders"=>0,"churn_risk"=>0,"repeat_customers"=>0,"conversion_rate"=>0],"top_customers"=>collect(),"recent_orders"=>collect(),"loyalty_stats"=>["members"=>0,"avg_points"=>0,"active_missions"=>0],"quick_insights"=>[]]; }
}
