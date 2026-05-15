<?php
namespace App\Http\Controllers;
class DesignerRoleController extends Controller {
  public function index(){
    $roles=[
      ['name'=>'Admin Desainer','slug'=>'admin_desainer','permissions'=>['Manage contributor','Manage all designs','Approve design','Reject design','Manage commission','Manage category','Manage profile']],
      ['name'=>'Contributor','slug'=>'contributor','permissions'=>['Manage own designs','Upload design','Edit own design','View own commission','Manage own profile']],
    ];
    return view('photobook.contributor.roles.index',compact('roles'));
  }
}
