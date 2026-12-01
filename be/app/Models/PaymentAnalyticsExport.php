<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class PaymentAnalyticsExport extends Model {
    use HasUuids;
    protected $table = "payment_analytics_exports";
    protected $primaryKey = "uuid";
    public $incrementing = false;
    protected $keyType = "string";
    protected $fillable = ["user_uuid","status","file_path","file_name","filters","period_label","error_message","completed_at"];
    protected $casts = ["filters"=>"array","completed_at"=>"datetime"];
    public function user(): BelongsTo { return $this->belongsTo(User::class, "user_uuid", "uuid"); }
}
