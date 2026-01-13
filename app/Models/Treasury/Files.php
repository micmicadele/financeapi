<?php

namespace App\Models\Treasury;

use App\Models\Deposits;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Files extends Model
{
    use HasFactory;

    protected $connection = "tfinance";
    protected $table = "trea_tbl_files";
    public $primaryKey = "file_id";
    public $timestamps = false;

    protected $fillable = [
        'reference_id',
        'file_name',
        'file_size',
        'path',
        'file_type',
        'document_type',
        'uploaded_by',
        'deleted_by',


    ];

    public function deposits()
    {
        return $this->belongsTo(Deposits::class, 'reference_id', 'uid');
    }
}
