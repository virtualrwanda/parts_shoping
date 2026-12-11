<?php
namespace App\Mail;
use App\Models\Product;
use Illuminate\Mail\Mailable;
class NewProductNewsletter extends Mailable
{
    public function __construct(public Product $product, public string $unsubscribeUrl) {}
    public function build() { return $this->subject('New at PSS: '.$this->product->name)->view('emails.new-product'); }
}
