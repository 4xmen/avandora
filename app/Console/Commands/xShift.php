<?php

namespace App\Console\Commands;

use App\Http\Controllers\XController;
use App\Models\Address;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Creator;
use App\Models\Customer;
use App\Models\Group;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Post;
use App\Models\Product;
use App\Models\Redirect;
use App\Models\User;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class xShift extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'xshift {action} {url?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'xshift migrate from wordpress';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        //

        $action = $this->argument('action');

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        switch ($action) {

            case 'clear':
                if (app()->environment('production')) {
                    $this->error('this command clear not available in production mode');
                    return 1;
                }
                if (!$this->confirm('Are you sure you want to clear all data?')) {
                    $this->info('This command canceled');
                    return 0;
                }
                // Delete migrated data in every table owned by the migration.
                foreach ([
                    'category_product',
                    'group_post',
                    'comments',
                    'addresses',
                    'orders',
                    'invoices',
                    'payments',
                    'media',
                    'categories',
                    'groups',
                    'posts',
                    'products',
                    'customers',
                    'creators',
                ] as $table) {
                    $this->emptyTable($table);
                }
                break;
            case 'category':
                if (Category::count() > 0) {
                    $this->error("The table must be empty to migrate");
                    return 2;
                }
                $this->emptyTable('categories');
                \Storage::deleteDirectory('public/categories');
                \Storage::makeDirectory('public/categories');
                \Storage::deleteDirectory('public/optimized/categories');
                $data = $this->fetchData('/product-categories');
                foreach ($data as $category) {
                    $c = new Category();
                    $c->id = $category->id;
                    $c->name = $category->title;
                    $c->description = $category->description;
                    $c->slug = urldecode($category->slug);
                    $c->parent_id = $category->parent_id == 0 ? null : $category->parent_id;
                    $c->save();
                    $this->checkRedirect($category->link, $c->webUrl());
                    if ($category->thumbnail != null) {
                        $path = parse_url($category->thumbnail, PHP_URL_PATH);
                        $info = pathinfo($path);
                        $temp = tempnam(sys_get_temp_dir(), 'TMP_');
                        if ($this->downloadToTemp($category->thumbnail, $temp)) {
                            \File::copy($temp, storage_path() . '/app/public/categories/' . $info['basename']);
                            $c->image = $info['basename'];
                            $c->save();
                            XController::saveOptimizedImage($c, 'image', 'categories', storage_path() . '/app/public/categories/' . $info['basename']);
                        } else {
                            $this->info('Error image download:', $category->thumbnail);
                        }
                    }
                }
                break;
            case 'group':
                if (Group::count() > 0) {
                    $this->error("The table must be empty to migrate");
                    return 2;
                }
                $this->emptyTable('groups');
                \Storage::deleteDirectory('public/groups');
                \Storage::makeDirectory('public/groups');
                \Storage::deleteDirectory('public/optimized/groups');
                $data = $this->fetchData('/categories');
                foreach ($data as $group) {
                    $g = new Group();
                    $g->id = $group->id;
                    $g->name = $group->title;
                    $g->description = $group->description;
                    $g->slug = urldecode($group->slug);
                    $g->parent_id = $group->parent_id == 0 ? null : $group->parent_id;
                    $g->save();
                    $this->checkRedirect($group->link, $g->webUrl());
                }
                break;
            case 'post':
                if (Post::count() > 0) {
                    $this->error("The table must be empty to migrate");
                    return 2;
                }
                $this->emptyTable('posts');
                $data = $this->fetchData('/posts');
                foreach ($data as $post) {
                    $p = new Post();
                    $p->id = $post->id;
                    $p->title = $post->title;
                    $p->slug = urldecode($post->slug);
                    $p->body = $post->content;
                    $p->subtitle = $post->excerpt;
                    $p->group_id = $post->categories[0] ?? Group::query()->value('id');
                    $p->user_id = User::first()->id;
                    $p->status = 1;
                    $p->hash = date('Ym') . str_pad(dechex(crc32($post->slug)), 8, '0', STR_PAD_LEFT);

                    if ($post->featured_image != false) {
                        $temp = tempnam(sys_get_temp_dir(), 'TMP_');
                        if ($this->downloadToTemp($post->featured_image, $temp)) {
                            $p->addMedia($temp)
                                ->preservingOriginal() //middle method
                                ->toMediaCollection();
                        }
                    }
                    $p->syncTags($post->tags);
                    if (!empty($post->categories)) {
                        $p->groups()->attach($post->categories);
                    }
                    $p->created_at = $post->date;
                    $p->save();
                    $this->checkRedirect($post->link, $p->webUrl());


                }
                break;
            case 'product':
                if (Product::count() > 0) {
                    $this->error("The table must be empty to migrate");
                    return 2;
                }
                $this->emptyTable('products');
                $data = $this->fetchData('/products');
                foreach ($data as $product) {
                    $p = new Product();
                    $p->id = $product->id;
                    $p->name = $product->name;
                    $p->slug = urldecode($product->slug);
                    $p->description = $product->description;
                    $p->excerpt = $product->short_description;
                    $p->category_id = $product->product_category_ids[0] ?? Category::query()->value('id');
                    $p->user_id = User::first()->id;
                    $p->status = 1;
                    // SKU is unique in Avandora, so skip a duplicate SKU from WordPress.
                    if ($product->sku != null && !Product::where('sku', $product->sku)->exists()) {
                        $p->sku = $product->sku;
                    }
                    if ($product->count != null) {
                        $p->stock_quantity = $product->count;
                    }

                    if ($product->price != null) {
                        $p->price = $product->price;
                    }


                    switch ($product->stock) {
                        case 'instock':
                            $p->stock_status = 'IN_STOCK';
                            break;
                        case 'onbackorder':
                            $p->stock_status = 'BACK_ORDER';
                            break;
                        case 'outofstock':
                            $p->stock_status = 'OUT_STOCK';
                            break;
                    }

                    foreach ($product->images as $image) {
                        $temp = tempnam(sys_get_temp_dir(), 'TMP_');
                        if ($this->downloadToTemp($image, $temp)) {
                            $p->addMedia($temp)
                                ->preservingOriginal() //middle method
                                ->toMediaCollection();
                        }
                    }
                    $p->categories()->attach($product->product_category_ids);
                    $p->created_at = $product->date;
                    $p->save();
                    $this->checkRedirect($product->link, $p->webUrl());
                    // WIP: additional_informations

                }
                break;
            case 'customer':
                if (Customer::count() > 0) {
                    $this->error("The table must be empty to migrate");
                    return 2;
                }
                $this->emptyTable('customers');
                $this->emptyTable('addresses');
                $data = $this->fetchData('/customers');
                foreach ($data as $customer) {
                    $c = new Customer();
                    $c->id = $customer->id;
                    $c->name = $customer->name;
                    $c->email = $customer->email;
                    $c->mobile = $this->uniqueMobile($customer->mobile ?? null);
                    // WordPress password hashes are not compatible with Laravel, so leave it null.
                    $c->password = null;
                    $c->created_at = $customer->registered_at;
                    $c->updated_at = $customer->registered_at;
                    $c->save();

                    // Save the billing and shipping addresses when they are present.
                    if (!empty($customer->billing)) {
                        $this->findOrCreateAddress($c, $customer->billing, $customer->registered_at);
                    }
                    if (!empty($customer->shipping)) {
                        $this->findOrCreateAddress($c, $customer->shipping, $customer->registered_at);
                    }
                }
                break;
            case 'order':
                if (Invoice::count() > 0 || Order::count() > 0) {
                    $this->error("The table must be empty to migrate");
                    return 2;
                }
                $this->emptyTable('orders');
                $this->emptyTable('invoices');
                $data = $this->fetchData('/orders');
                foreach ($data as $order) {
                    // Draft orders are not real orders and have no Avandora status.
                    $status = $this->mapOrderStatus($order->status);
                    if ($status === null) {
                        $this->warn("Skipped order {$order->id}: unsupported status {$order->status}");
                        continue;
                    }

                    // Find the migrated customer by WordPress user ID, then by billing email.
                    $customer = Customer::find($order->customer_id);
                    if (!$customer && !empty($order->billing_email)) {
                        $customer = Customer::where('email', $order->billing_email)->first();
                    }
                    if (!$customer) {
                        $this->warn("Skipped order {$order->id}: customer not found");
                        continue;
                    }
                    if (empty($order->items)) {
                        $this->warn("Skipped order {$order->id}: no line items");
                        continue;
                    }

                    // Create the invoice with the same ID as the WooCommerce order.
                    $invoice = new Invoice();
                    $invoice->id = $order->id;
                    $invoice->customer_id = $customer->id;
                    $invoice->status = $status;
                    $invoice->total_price = $order->total;
                    $invoice->count = array_sum(array_map(fn ($item) => (int) $item->quantity, $order->items));
                    $invoice->hash = $this->uniqueInvoiceHash();
                    $invoice->desc = 'WooCommerce order #' . $order->number;
                    $invoice->meta = [
                        'source' => 'woocommerce',
                        'order_number' => $order->number,
                        'currency' => $order->currency,
                        'payment_method' => $order->payment_method,
                    ];

                    // Prefer the shipping address, fall back to the billing address.
                    $address = !empty($order->shipping->address_1) ? $order->shipping : $order->billing;
                    if (!empty($address->address_1)) {
                        $saved = $this->findOrCreateAddress($customer, $address, $order->date);
                        if ($saved) {
                            $invoice->address_id = $saved->id;
                        }
                        $invoice->address_alt = $this->addressLine($address);
                    }

                    $invoice->created_at = $order->date;
                    $invoice->updated_at = $order->date;
                    $invoice->save();

                    // Add the order lines; skip a line if its product was not migrated.
                    foreach ($order->items as $item) {
                        if (!Product::whereKey($item->product_id)->exists()) {
                            $this->warn("Skipped item of order {$order->id}: product {$item->product_id} not found");
                            continue;
                        }
                        $o = new Order();
                        $o->invoice_id = $invoice->id;
                        $o->product_id = $item->product_id;
                        $o->count = max(1, (int) $item->quantity);
                        $o->price_total = $item->total;
                        if (!empty($item->meta)) {
                            $o->data = json_encode($item->meta);
                        }
                        $o->created_at = $order->date;
                        $o->updated_at = $order->date;
                        $o->save();
                    }
                }
                break;
            case 'comment':
                if (Comment::count() > 0) {
                    $this->error("The table must be empty to migrate");
                    return 2;
                }
                $this->emptyTable('comments');
                $data = $this->fetchData('/comments');
                foreach ($data as $comment) {
                    // Map the WordPress post type to the Avandora commentable model.
                    $is_product = $comment->post_type === 'product';
                    $type = $is_product ? Product::class : Post::class;
                    $exists = $is_product
                        ? Product::whereKey($comment->post_id)->exists()
                        : Post::whereKey($comment->post_id)->exists();
                    if (!$exists) {
                        $this->warn("Skipped comment {$comment->id}: target {$comment->post_id} not found");
                        continue;
                    }

                    $c = new Comment();
                    $c->id = $comment->id;
                    $c->body = $comment->content;
                    $c->name = $comment->author ?: null;
                    $c->email = $comment->email ?: null;
                    $c->ip = $comment->ip ?: '';
                    $c->status = (int) $comment->approved;
                    $c->parent_id = $comment->parent_id ?: null;
                    $c->commentable_type = $type;
                    $c->commentable_id = $comment->post_id;
                    $c->created_at = $comment->date;
                    $c->updated_at = $comment->date;
                    $c->save();
                }
                break;
            default:
                $this->error("unknown action");

        }


    }

    /**
     * get json data
     * @param string $url
     * @return false|mixed
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function fetchData(string $url)
    {
        if ($this->argument('url') == null) {
            $this->error('url is necessary to migrate');
            return false;
        }
        $req = trim($this->argument('url'), '/') . '/wp-json/xshift/v1' . $url;
        $x = new Client();
        $response = $x->request('GET', $req);

        $body = $response->getBody()->getContents();

        $data = json_decode($body, false);

        return $data;
    }


    /**
     * download a file from a given url and save it to the specified path.
     *
     * @param string $url full url of the file (e.g. https://example.com/image.jpg)
     * @param string $fullPath absolute path where the file should be stored
     * @return bool            true on success, false on failure
     */
    function downloadToTemp(string $url, string $fullPath): bool
    {
        try {
            // create a guzzle client with timeout and streaming enabled
            $client = new Client([
                'timeout' => 30,
                'stream' => true,
            ]);

            // send a GET request; do not throw exceptions for 4xx/5xx responses
            $response = $client->request('GET', $url, [
                'http_errors' => false,
            ]);

            // if the response is not 200, treat it as a failure
            if ($response->getStatusCode() !== 200) {
                return false;
            }

            // ensure the directory for the target file exists
            $dir = dirname($fullPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            // write the response stream to the file in chunks
            $bodyStream = $response->getBody();
            $handle = fopen($fullPath, 'wb');
            if ($handle === false) {
                return false;
            }

            while (!$bodyStream->eof()) {
                fwrite($handle, $bodyStream->read(8192));
            }

            fclose($handle);
            $bodyStream->close();

            return true;
        } catch (\Throwable $e) {
            // optional: log the error
            // logger()->error($e);
            return false;
        }
    }

    /**
     * Returns only the path component of a URL.
     *
     * @param string $url The full URL (e.g. "http://wp.test/category/uncategorized/")
     * @return string     The path (e.g. "/category/uncategorized/")
     */
    function getUrlPath(string $url): string
    {
        // Parse the URL and get the path component
        $path = parse_url($url, PHP_URL_PATH);

        // Ensure the path starts with a slash
        if ($path === null) {
            return '/';
        }
        return '/' . ltrim($path, '/');
    }

    /**
     * Delete every row of a table.
     *
     * TRUNCATE needs the DROP privilege, which the application DB user may not have.
     *
     * @param string $table Table name.
     * @return void
     */
    private function emptyTable(string $table): void
    {
        DB::table($table)->delete();
    }

    /**
     * Map a WooCommerce order status to an Avandora invoice status.
     *
     * @param string $status WooCommerce status without the wc- prefix.
     * @return string|null Avandora status, or null when the order must be skipped.
     */
    private function mapOrderStatus(string $status): ?string
    {
        // Draft checkout orders have no equivalent in Avandora.
        $map = [
            'completed' => Invoice::COMPLETED,
            'processing' => Invoice::PROCESSING,
            'pending' => Invoice::PENDING,
            'on-hold' => Invoice::PENDING,
            'failed' => Invoice::FAILED,
            'cancelled' => Invoice::CANCELED,
            'refunded' => Invoice::CANCELED,
        ];

        return $map[$status] ?? null;
    }

    /**
     * Build a unique invoice hash for a migrated order.
     *
     * @return string
     */
    private function uniqueInvoiceHash(): string
    {
        // Retry until the random hash is not used by another invoice.
        do {
            $hash = generateUniqueID(12);
        } while (Invoice::where('hash', $hash)->exists());

        return $hash;
    }

    /**
     * Return a mobile number that fits the column and is not already used.
     *
     * @param string|null $mobile Raw phone number from WordPress.
     * @return string|null
     */
    private function uniqueMobile(?string $mobile): ?string
    {
        $mobile = trim((string) $mobile);

        // The column is 15 characters and must be unique, so drop unusable values.
        if ($mobile === '' || strlen($mobile) > 15) {
            return null;
        }
        if (Customer::where('mobile', $mobile)->exists()) {
            return null;
        }

        return $mobile;
    }

    /**
     * Format an address object as one readable line.
     *
     * @param object $address Address data from the WP endpoint.
     * @return string
     */
    private function addressLine($address): string
    {
        $parts = [
            $address->address_1 ?? '',
            $address->address_2 ?? '',
            $address->city ?? '',
            $address->state ?? '',
            $address->postcode ?? '',
            $address->country ?? '',
        ];

        // Remove empty parts and join the rest with commas.
        return implode(', ', array_filter(array_map('trim', $parts), fn ($part) => $part !== ''));
    }

    /**
     * Find an existing address for the customer, or create it from WP data.
     *
     * @param Customer $customer Customer model.
     * @param object   $address  Address data from the WP endpoint.
     * @param string|null $date  Date to use for the timestamps.
     * @return Address|null
     */
    private function findOrCreateAddress(Customer $customer, $address, ?string $date = null): ?Address
    {
        $line = $this->addressLine($address);
        if ($line === '') {
            return null;
        }

        $zip = trim((string) ($address->postcode ?? ''));

        // Reuse an identical address so billing and shipping do not duplicate.
        $existing = Address::where('customer_id', $customer->id)
            ->where('address', $line)
            ->where('zip', $zip)
            ->first();
        if ($existing) {
            return $existing;
        }

        $a = new Address();
        $a->customer_id = $customer->id;
        $a->address = $line;
        $a->zip = $zip;
        // Keep the extra WP fields as JSON; state and city IDs stay null.
        $a->data = json_encode([
            'first_name' => $address->first_name ?? '',
            'last_name' => $address->last_name ?? '',
            'company' => $address->company ?? '',
            'city' => $address->city ?? '',
            'state' => $address->state ?? '',
            'country' => $address->country ?? '',
            'email' => $address->email ?? '',
            'phone' => $address->phone ?? '',
        ]);
        $a->created_at = $date;
        $a->updated_at = $date;
        $a->save();

        return $a;
    }

    public function checkRedirect($old, $new)
    {

        $old = $this->getUrlPath($old);
        $new = $this->getUrlPath($new);
        if (trim($old,'/') !== trim($new,'/')) {
            $r = new Redirect();
            $r->source = rtrim($old,'/');
            $r->destination = $new;
            $r->status = 1;
            $r->expire = date('y-m-d', strtotime('+180 days'));
            $r->save();
        }
    }

}
