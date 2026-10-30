<?php

namespace App\Models\Utils;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttachedDocuments extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = "tbl_documents";
    public $primaryKey = "id";
    public $timestamps = false;
    public $fillable = [
        'document_type',
        'reference_document',
        'reference_number',
        'file_name',
        'branch_code',
    ];
}
