<?php
namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tFin_GlTrans extends Model
{
 use HasFactory;

 protected $_connection = 'sqlsrv';
 protected $_table      = 'tfin_gltrans';
 protected $_fillable   = [
  "brcode",
  "acctcode",
  "refno",
  "refdate",
  "particulars",
  "debit",
  "credit",
  "balance",
  "cutoffdate",
  "remarks",
  "posted",
  "bbdr",
  "bbcr",
  "ebdr",
  "ebcr",
 ];
 public $timestamps = false;
}
