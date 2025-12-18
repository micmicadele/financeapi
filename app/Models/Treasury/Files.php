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
    protected $fillable = [
        'file_id',
        'file_name',
        'file_size',
        'path',
        'file_type',
        'uploaded_by',
        'deleted_by',
    ];

    public function deposits()
    {
        return $this->belongsTo(Deposits::class, 'file_id');
    }
}
