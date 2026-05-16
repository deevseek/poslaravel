<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PhotobookContributorDesign;
use App\Models\PhotobookOrder;
use App\Models\PhotobookProduct;
use Illuminate\Http\Request;

class PhotobookV1Controller extends Controller
{
    public function products(){ return PhotobookProduct::where('is_active', true)->paginate(20); }
    public function showProduct($id){ return PhotobookProduct::where('is_active', true)->findOrFail($id); }

    public function designs(){
        $designs = PhotobookContributorDesign::with('contributor:id,name')->where('status','approved')->where('is_active',true)->latest()->paginate(20);
        $designs->getCollection()->transform(fn ($d) => $this->mapDesign($d));
        return $designs;
    }
    public function showDesign($id){ return $this->mapDesign(PhotobookContributorDesign::with('contributor:id,name')->where('status','approved')->where('is_active',true)->findOrFail($id)); }

    public function downloadIdml($id){ $d=PhotobookContributorDesign::where('status','approved')->where('is_active',true)->findOrFail($id); abort_unless($d->idml_file,404,'IDML not found'); return response()->json(['idml_file_url'=>asset('storage/'.str_replace('public/','',$d->idml_file))]); }
    private function mapDesign(PhotobookContributorDesign $d): array { return ['id'=>$d->id,'title'=>$d->title,'category'=>$d->category,'theme'=>$d->theme,'thumbnail_url'=>$d->thumbnail_url,'idml_file_url'=>$d->idml_file_url,'download_idml_endpoint'=>url("/api/v1/photobook/designs/{$d->id}/download-idml"),'total_pages'=>$d->total_pages,'page_size'=>$d->page_size,'design_schema'=>$d->design_schema,'contributor_name'=>$d->contributor?->name,'description'=>$d->description]; }

    public function calculatePrice(Request $r){$d=$r->validate(['product_id'=>'required|exists:photobook_products,id','design_id'=>'nullable|exists:photobook_contributor_designs,id','page_count'=>'required|integer|min:1','print_quantity'=>'required|integer|min:1']);$p=PhotobookProduct::findOrFail($d['product_id']);$extra=max(0,$d['page_count']-(int)$p->default_pages);$add=$extra*(float)$p->additional_page_price*(int)$d['print_quantity'];$subtotal=((float)$p->base_price*(int)$d['print_quantity'])+$add;$design=0;if(!empty($d['design_id'])){$design=(float)(PhotobookContributorDesign::find($d['design_id'])->price??0);}return ['base_price'=>(float)$p->base_price,'additional_page_total'=>$add,'design_price'=>$design,'subtotal_print'=>$subtotal,'total_before_shipping'=>$subtotal+$design];}

    public function uploadPhoto(Request $r){$c=$r->attributes->get('photobook_customer');$d=$r->validate(['order_number'=>'required|exists:photobook_orders,order_number','photo'=>'required|file|mimes:jpg,jpeg,png,webp|max:20480']);$o=PhotobookOrder::where('order_number',$d['order_number'])->where('customer_id',$c->id)->firstOrFail();$path=$r->file('photo')->store("public/photobook/{$o->order_number}/photos");$photo=$o->photos()->create(['original_file'=>$path,'file_name'=>$r->file('photo')->getClientOriginalName(),'file_size'=>$r->file('photo')->getSize(),'mime_type'=>$r->file('photo')->getMimeType()]);return response()->json($photo,201);}    
}
