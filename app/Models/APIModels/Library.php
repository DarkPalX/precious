<?php

namespace App\Models\APIModels;

use \Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

use Session;
use Hash;
use View;
use Input;
use Image;

use App\Models\APIModels\Misc;

class Library extends Model
{

 public function getLibraryList($data){

    $Status=$data['Status'];
    $SearchText=$data['SearchText'];
    $Limit=$data['Limit'];
    $PageNo=$data['PageNo'];

    $UserID = isset($data['UserID']) ? (int)$data['UserID'] : 0;

    $CacheKey = 'library_list_' . $UserID . '_' . md5($SearchText);

    $list = Cache::remember($CacheKey, now()->addSeconds(40), function () use ($UserID, $SearchText) {

        $query = DB::table('customer_libraries as lib')
            ->join('products as prds', 'prds.id', '=', 'lib.product_id')
            ->leftJoin('vw_product_primary_image as img', 'img.product_id', '=', 'prds.id')
            ->leftJoin('vw_product_rating as rt', 'rt.product_id', '=', 'prds.id')

            ->leftJoin('vw_product_active_promo as promo', 'promo.product_id', '=', 'prds.id')

            ->leftJoin('vw_customer_bookmarks as bm', function ($join) use ($UserID) {
                $join->on('bm.product_id', '=', 'prds.id')
                     ->where('bm.customer_id', '=', $UserID);
            })

             ->leftJoin('vw_customer_library as cl', function ($join) use ($UserID) {
                $join->on('cl.product_id', '=', 'prds.id')
                     ->where('cl.user_id', '=', $UserID);
            })

            ->leftJoin('vw_customer_favorites as cf', function ($join) use ($UserID) {
                $join->on('cf.product_id', '=', 'prds.id')
                     ->where('cf.user_id', '=', $UserID);
            })

            ->selectraw("
                prds.id as book_ID,

                COALESCE(prds.name,'') as name,
                COALESCE(prds.author,'') as author,
                COALESCE(prds.subtitle,'') as subtitle,
                COALESCE(prds.description,'') as short_description,

                COALESCE(prds.slug,'') as slug,
                COALESCE(prds.file_url,'') as file_url,

                COALESCE(prds.category_id,0) as category_id,
                COALESCE(prds.book_type,'') as book_type,

                COALESCE(prds.genre, '') AS genre,
                COALESCE(prds.chapters, 0) AS total_chapters,

                COALESCE(prds.sku,'') as sku,
                COALESCE(prds.size,'') as size,
                COALESCE(prds.weight,'') as weight,
                COALESCE(prds.texture,'') as texture,
                COALESCE(prds.uom,'') as uom,

                COALESCE(prds.is_featured,0) as is_featured,
                COALESCE(prds.is_best_seller,0) as is_best_seller,
                COALESCE(prds.is_free,0) as is_free,
                COALESCE(prds.is_premium,0) as is_premium,

                COALESCE(prds.ebook_price,0) as price,
                COALESCE(prds.ebook_discount_price,0) as discount_price,

                COALESCE(prds.reorder_point,0) as reorder_point,
                 COALESCE(prds.read_count, 0) + COALESCE(prds.old_read_count, 0) AS read_count,

                CONCAT(
                    COALESCE(prds.name, ''), ' ',
                    COALESCE(prds.author, ''), '',
                    COALESCE(prds.book_type, ''), '',
                    COALESCE(prds.subtitle, '')
                ) AS search_fields,

                COALESCE(img.image_path, '') as image_path,
                COALESCE(rt.rating, 0) as rating,
                COALESCE(promo.promo_discount_percent, 0) as promo_discount_percent,
                COALESCE(prds.ebook_price - (promo.promo_discount_percent / 100 * prds.ebook_price),0) as promo_discount_price,

                COALESCE(cf.product_id, 0) AS product_favorite_exist,

                COALESCE(bm.chapter_no, '') as chapter_no,

                 COALESCE(cl.product_id, 0) AS product_library_exist,
                COALESCE(cf.product_id, 0) AS product_favorite_exist,

                COALESCE(prds.status,'') as status
            ");

        $query->where("lib.user_id",'=',$UserID);
        $query->whereNotNull("prds.file_url");

        //   if($SearchText != ''){
        //     $arSearchText = explode(" ",$SearchText);
        //     if(count($arSearchText) > 0){
        //         for($x=0; $x< count($arSearchText); $x++) {
        //             $query->whereraw(
        //                 "CONCAT_WS(' ',
        //                     COALESCE(prds.name,''),
        //                     COALESCE(prds.author,''),
        //                     COALESCE(prds.subtitle,'')
        //                 ) like ?", ['%'.$arSearchText[$x].'%']
        //             );
        //          }
        //     }
        // }

        // if($Limit > 0){
        //   $query->limit($Limit);
        //   $query->offset(($PageNo-1) * $Limit);
        // }

        $query->orderBy("prds.name","ASC");
        return $query->limit(100)->get(); // get temp 50
    });

    return $list;
}
  

public function getSubscribedReadBooksList($data){

    $Status=$data['Status'];
    $SearchText=$data['SearchText'];
    $Limit=$data['Limit'];
    $PageNo=$data['PageNo'];

    $UserID = isset($data['UserID']) ? (int)$data['UserID'] : 0;

    $CacheKey = 'subscribed_read_books_' . $UserID . '_' . md5($SearchText);

    $list = Cache::remember($CacheKey, now()->addMinutes(3), function () use ($UserID, $SearchText) {

        $query = DB::table('subscribed_books as rbooks')
            ->leftJoin('products as prds', 'prds.id', '=', 'rbooks.product_id')
            ->leftJoin('vw_product_primary_image as img', 'img.product_id', '=', 'rbooks.product_id')
            ->leftJoin('vw_product_rating as rt', 'rt.product_id', '=', 'prds.id')

            ->leftJoin('vw_product_active_promo as promo', 'promo.product_id', '=', 'rbooks.product_id')

            ->leftJoin('vw_customer_bookmarks as bm', function ($join) use ($UserID) {
                $join->on('bm.product_id', '=', 'prds.id')
                     ->where('bm.customer_id', '=', $UserID);
            })

              ->leftJoin('vw_customer_library as cl', function ($join) use ($UserID) {
                $join->on('cl.product_id', '=', 'prds.id')
                     ->where('cl.user_id', '=', $UserID);
            })

            ->leftJoin('vw_customer_favorites as cf', function ($join) use ($UserID) {
                $join->on('cf.product_id', '=', 'prds.id')
                     ->where('cf.user_id', '=', $UserID);
            })

            ->selectraw("
                prds.id as book_ID,

                COALESCE(prds.name,'') as name,
                COALESCE(prds.author,'') as author,
                COALESCE(prds.subtitle,'') as subtitle,
                COALESCE(prds.description,'') as short_description,

                COALESCE(prds.slug,'') as slug,
                COALESCE(prds.file_url,'') as file_url,

                COALESCE(prds.category_id,0) as category_id,
                COALESCE(prds.book_type,'') as book_type,

                COALESCE(prds.genre, '') AS genre,
                COALESCE(prds.chapters, 0) AS total_chapters,

                COALESCE(prds.sku,'') as sku,
                COALESCE(prds.size,'') as size,
                COALESCE(prds.weight,'') as weight,
                COALESCE(prds.texture,'') as texture,
                COALESCE(prds.uom,'') as uom,

                COALESCE(prds.is_featured,0) as is_featured,
                COALESCE(prds.is_best_seller,0) as is_best_seller,
                COALESCE(prds.is_free,0) as is_free,
                COALESCE(prds.is_premium,0) as is_premium,

                COALESCE(prds.ebook_price,0) as price,
                COALESCE(prds.ebook_discount_price,0) as discount_price,

                COALESCE(prds.reorder_point,0) as reorder_point,
                 COALESCE(prds.read_count, 0) + COALESCE(prds.old_read_count, 0) AS read_count,

                CONCAT(COALESCE(prds.name,''),' ', COALESCE(prds.author,''),'', COALESCE(prds.book_type,'') ,'', COALESCE(prds.subtitle,'')) as search_fields,

                COALESCE(img.image_path, '') as image_path,
                COALESCE(rt.rating, 0) as rating,
                COALESCE(promo.promo_discount_percent, 0) as promo_discount_percent,
                COALESCE(prds.ebook_price - (promo.promo_discount_percent / 100 * prds.ebook_price),0) as promo_discount_price,

                COALESCE(bm.chapter_no, '') as chapter_no,

                COALESCE(cl.product_id, 0) AS product_library_exist,
                COALESCE(cf.product_id, 0) AS product_favorite_exist,

                COALESCE(prds.status,'') as status
            ");

        $query->where("rbooks.user_id",'=',$UserID);
        $query->whereNull("rbooks.deleted_at");
        $query->where("rbooks.is_read",'=',1);
        $query->where("prds.status",'=','PUBLISHED');
        
        if($SearchText != ''){
            $arSearchText = explode(" ",$SearchText);
            if(count($arSearchText) > 0){
                for($x=0; $x< count($arSearchText); $x++) {
                    $query->whereraw(
                        "CONCAT_WS(' ',
                            COALESCE(prds.name,''),
                            COALESCE(prds.author,''),
                            COALESCE(prds.subtitle,'')
                        ) like ?", ['%'.$arSearchText[$x].'%']
                    );
                }
            }
        }

        // if($Limit > 0){
        //   $query->limit($Limit);
        //   $query->offset(($PageNo-1) * $Limit);
        // }

        $query->orderBy("prds.name","ASC");
        return $query->limit(100)->get();  // get temp 50
    });

    return $list;
}

 public function checkProductsIfExistInLibrary($ProductID,$CustomerID){
      
    $IsExist = false; 
    
    $list = DB::table('customer_libraries')          
        ->whereRaw('user_id=?',[$CustomerID])    
        ->whereRaw('product_id=?',[$ProductID])                                    
        ->get();

    if(count($list)>0){
        $IsExist=true;
    }else{
        $IsExist=false;
    }    
    return $IsExist;
  }

   public function checkProductsIfExistInSubscribeLibrary($ProductID,$CustomerID){
      
    $IsExist = false; 
    
    $list = DB::table('subscribed_books')          
        ->whereRaw('user_id=?',[$CustomerID])    
        ->whereRaw('product_id=?',[$ProductID])                                    
        ->where('is_read','=',1)
        ->where('deleted_at','=',null)
        ->get();

    if(count($list)>0){
        $IsExist=true;
    }else{
        $IsExist=false;
    }
    
    return $IsExist;
  }

  public function saveReadSubscribedBooks($data){

    $TODAY = date("Y-m-d H:i:s");
    
    $UserID=$data['UserID'];    
    $ProductID=$data['ProductID'];    
    $IsRead=$data['IsRead'];    

    $info = DB::table('subscribed_books')          
          ->whereRaw('user_id=?',[$UserID])    
          ->whereRaw('product_id=?',[$ProductID])          
          ->first();

        if(isset($info)<=0){

            $ReadBookID = DB::table('subscribed_books')
            ->insertGetId([                                            
              'user_id' => $UserID,              
              'product_id' => $ProductID,                                            
              'is_read' => $IsRead,                                                      
              'is_downloaded' => 0,                                                      
              'created_at' => $TODAY             
            ]);
    } 
                
  }

    public function removeSubscribedBooks($data){

    $TODAY = date("Y-m-d H:i:s");
    
    $UserID=$data['UserID'];    
    $ProductID=$data['ProductID'];     

    $info = DB::table('subscribed_books')          
          ->whereRaw('user_id=?',[$UserID])    
          ->whereRaw('product_id=?',[$ProductID])          
          ->first();

        if(isset($info)>0){
            DB::table('subscribed_books')
            ->where('user_id', $UserID)
            ->where('product_id', $ProductID)
            ->delete();
         } 
          
      return "Success";          
  }

  public function checkProductsIfExistInSubscribedBooks($ProductID,$CustomerID){
      
    $IsExist = false; 
    
    $list = DB::table('subscribed_books')          
        ->whereRaw('user_id=?',[$CustomerID])    
        ->whereRaw('product_id=?',[$ProductID])                                          
        ->get();

    if(count($list)>0){
        $IsExist=true;
    }else{
        $IsExist=false;
    }
    
    return $IsExist;
  }

  public function saveDownloadSubscribedBooks($data){

    $TODAY = date("Y-m-d H:i:s");
    $PaymentDate = date("Y-m-d");

    $UserID=$data['UserID'];    
    $ProductID=$data['ProductID'];    
    $IsSubscribe=$data['IsSubscribed'];    
    $IsDownloaded=$data['IsDownloaded'];


    DB::table('subscribed_books')
      ->where('user_id',$UserID)                  
      ->where('product_id',$ProductID)
      ->update([                                  
            'is_downloaded' => $IsDownloaded,
            'updated_at' => $TODAY,            
       ]);  

  }

  public function checkProductsIfExistInDownloadSubscribedBooks($ProductID,$CustomerID){
      
    $IsExist = false; 
    
    $list = DB::table('subscribed_books')          
        ->whereRaw('user_id=?',[$CustomerID])    
        ->whereRaw('product_id=?',[$ProductID])  
        ->where('is_downloaded',"=",1)                                      
        ->get();

    if(count($list)>0){
        $IsExist=true;
    }else{
        $IsExist=false;
    }
    
    return $IsExist;
  }


}