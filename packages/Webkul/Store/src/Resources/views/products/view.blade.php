@inject ('reviewHelper', 'Webkul\Product\Helpers\Review')
@inject ('productViewHelper', 'Webkul\Product\Helpers\View')

@php
    $avgRatings = $reviewHelper->getAverageRating($product);

    $percentageRatings = $reviewHelper->getPercentageRating($product);

    $customAttributeValues = $productViewHelper->getAdditionalData($product);

    $attributeData = collect($customAttributeValues)->filter(fn ($item) => ! empty($item['value']));

    // Get bundle child images if product is bundle type
    $bundleChildImages = $product->type === 'bundle' ? app('Webkul\Product\Helpers\BundleOption')->getBundleChildImages($product) : [];

    // Check if product or any bundle child is on preorder
    $isPreorder = $product->preorder;
    if ($product->type === 'bundle' && !$isPreorder) {
        $bundleConfig = app('Webkul\Product\Helpers\BundleOption')->getBundleConfig($product);
        if (!empty($bundleConfig['options'])) {
            foreach ($bundleConfig['options'] as $option) {
                if (!empty($option['products'])) {
                    foreach ($option['products'] as $childProduct) {
                        // Check if child product (especially simple/vinyle type) has preorder attribute
                        if (!empty($childProduct['product_id'])) {
                            $childProductModel = \Webkul\Product\Models\Product::find($childProduct['product_id']);
                            if ($childProductModel && $childProductModel->type === 'simple') {
                                // For simple products, check the preorder attribute directly
                                $preorderAttr = $childProductModel->getAttribute('preorder');
                                if ($preorderAttr || !empty($childProduct['preorder'])) {
                                    $isPreorder = true;
                                    break 2;
                                }
                            }
                        }
                    }
                }
            }
        }
    }
@endphp

<!-- SEO Meta Content -->
@push('meta')
    <meta name="description" content="{{ trim($product->meta_description) != "" ? $product->meta_description : \Illuminate\Support\Str::limit(strip_tags($product->description), 120, '') }}"/>

    <meta name="keywords" content="{{ $product->meta_keywords }}"/>

    @if (core()->getConfigData('catalog.rich_snippets.products.enable'))
        <script type="application/ld+json">
            {!! app('Webkul\Product\Helpers\SEO')->getProductJsonLd($product) !!}
        </script>
    @endif

    <?php $productBaseImage = product_image()->getProductBaseImage($product); ?>

    <meta name="twitter:card" content="summary_large_image" />

    <meta name="twitter:title" content="{{ $product->name }}" />

    <meta name="twitter:description" content="{!! htmlspecialchars(trim(strip_tags($product->description))) !!}" />

    <meta name="twitter:image:alt" content="" />

    <meta name="twitter:image" content="{{ $productBaseImage['medium_image_url'] }}" />

    <meta property="og:type" content="og:product" />

    <meta property="og:title" content="{{ $product->name }}" />

    <meta property="og:image" content="{{ $productBaseImage['medium_image_url'] }}" />

    <meta property="og:description" content="{!! htmlspecialchars(trim(strip_tags($product->description))) !!}" />

    <meta property="og:url" content="{{ route('shop.product_or_category.index', $product->url_key) }}" />
@endPush

<!-- Page Layout -->
<x-shop::layouts>
    <!-- Page Title -->
    <x-slot:title>
        {{ trim($product->meta_title) != "" ? $product->meta_title : $product->name }}
    </x-slot>

    {!! view_render_event('bagisto.shop.products.view.before', ['product' => $product]) !!}

    <!-- Breadcrumbs -->
    @if ((core()->getConfigData('general.general.breadcrumbs.shop')))
    <div class="container px-[60px] max-lg:px-8 max-md:mt-4 max-md:px-4 max-md:text-sm max-sm:text-xs">
        <div class="mb-[18px] flex justify-start max-lg:hidden">
            <x-shop::breadcrumbs
                name="product"
                :entity="$product"
            />
        </div>
        </div>
    @endif

    <!-- Product Information Vue Component -->
    <v-product>
        <x-shop::shimmer.products.view />
    </v-product>

    <!-- Information Section -->
    <div class="1180:mt-12">
        <div class="max-1180:hidden">
            <x-shop::tabs
                position="center"
                ref="productTabs"
            >
                <!-- Description Tab -->
                {!! view_render_event('bagisto.shop.products.view.description.before', ['product' => $product]) !!}

                <x-shop::tabs.item
                    id="descritpion-tab"
                    class="container mt-[40px] !p-0"
                    :title="trans('shop::app.products.view.description')"
                    :is-selected="true"
                >
                    <div class="container mt-[40px] max-1180:px-5">
                        <p class="text-lg text-justify text-zinc-500 max-1180:text-sm">
                            {!! $product->description !!}
                        </p>
                        @if($product->credits)
                            <p class="mt-6 text-lg font-bold text-zinc-500 max-1180:text-sm">
                                CRÉDITS
                            </p>
                            <p class="text-lg text-zinc-500 max-1180:text-sm">
                                {!! $product->credits !!}
                            </p>
                        @endif
                    </div>
                </x-shop::tabs.item>

                {!! view_render_event('bagisto.shop.products.view.description.after', ['product' => $product]) !!}
                
                @if ($product->ecouter)
                    <x-shop::tabs.item
                        class="container mt-[40px] !p-0"
                        title="Écouter"
                    >
                        <div class="container mt-[60px] max-1180:px-5">
                            <p class="text-lg text-justify text-zinc-500 max-1180:text-sm">
                                {!! $product->ecouter !!}
                            </p>
                        </div>
                    </x-shop::tabs.item>
                @endif

                @foreach($product->videoclips as $videoclip)
                    @if(!is_null($videoclip))
                        @if($loop->first)
                            <x-shop::tabs.item
                                class="container mt-[40px] !p-0"
                                title="Vidéoclip"
                            >
                        @endif
                        <div class="container mt-[60px] max-1180:px-5">
                            <div class="flex flex-row gap-6">
                                @foreach($product->videoclips as $videoclip)  
                                    @if(!is_null($videoclip))
                                        <!--<lite-youtube style="--lite-youtube-frame-shadow-visible: no;" class="rounded-lg border border-black" autoload videotitle="{!! $videoclip->name !!}" videoid="{!! $videoclip->youtubetoken !!}"></lite-youtube>-->
                                        <iframe title="{!! $videoclip->name !!}" src="https://indymotion.fr/videos/embed/{!! $videoclip->youtubetoken !!}?warningTitle=0&amp;peertubeLink=0" style="border: 0px;" allow="fullscreen" sandbox="allow-same-origin allow-scripts allow-popups allow-forms"></iframe>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                        </x-shop::tabs.item>
                    @endif
                @endforeach
            </x-shop::tabs>
        </div>
    </div>

    <!-- Information Section -->
    <div class="container mt-6 grid gap-3 !p-0 max-1180:px-5 1180:hidden">
        <!-- Description Accordion -->
        <x-shop::accordion
            class="max-md:border-none"
            :is-active="true"
        >
            <x-slot:header id="backgroundTableHeaderFooter" class="max-md:!py-3 max-sm:!py-2">
                <p class="text-base font-medium 1180:hidden">
                    @lang('shop::app.products.view.description')
                </p>
            </x-slot>

            <x-slot:content class="max-sm:px-0">
                <div class="mb-5 text-lg text-zinc-500 max-1180:text-sm max-md:mb-1 max-md:px-4 max-sm:mt-2">
                    {!! $product->description !!}
                </div>
                @if($product->credits)
                    <div class="mb-5 mt-5 font-bold text-lg text-zinc-500 max-1180:text-sm max-md:mb-1 max-md:px-4">
                        <p>CRÉDITS</p>
                    </div>
                    <div class="mb-5 text-lg text-zinc-500 max-1180:text-sm max-md:mb-1 max-md:px-4">
                        {!! $product->credits !!}
                    </div>
                @endif
            </x-slot>
        </x-shop::accordion>

        @if ($product->ecouter)
            <!-- Ecouter Accordion -->
            <x-shop::accordion
                class="max-md:border-none"
                :is-active="true"
            >
                <x-slot:header id="backgroundTableHeaderFooter" class="max-md:!py-3 max-sm:!py-2">
                    <p class="text-base font-medium 1180:hidden">
                        Écouter
                    </p>
                </x-slot>

                <x-slot:content class="max-sm:px-0">
                    <div class="mb-5 text-lg text-zinc-500 max-1180:text-sm max-md:mb-1 max-md:px-4 max-sm:mt-3">
                        {!! $product->ecouter !!}

                    </div>
                </x-slot>
            </x-shop::accordion>
        @endif
        @foreach($product->videoclips as $videoclip)
            @if(!is_null($videoclip))
                <!-- Ecouter Accordion -->
                @if($loop->first)
                <x-shop::accordion
                    class="max-md:border-none"
                    :is-active="true"
                >
                    <x-slot:header id="backgroundTableHeaderFooter" class="max-md:!py-3 max-sm:!py-2">
                        <p class="text-base font-medium 1180:hidden">
                            Videoclip
                        </p>
                    </x-slot>

                    <x-slot:content class="max-sm:px-0">
                        <div class="mb-5 text-lg text-zinc-500 max-1180:text-sm max-md:mb-1 max-md:px-4 max-sm:mt-3">
                            <div class="grid grid-cols-2 gap-6 max-sm:grid-cols-1">
                                @foreach($product->videoclips as $videoclip)  
                                    @if(!is_null($videoclip))
                                        <lite-youtube style="--lite-youtube-frame-shadow-visible: no;" class="rounded-lg border border-black" autoload videotitle="{!! $videoclip->name !!}" videoid="{!! $videoclip->youtubetoken !!}"></lite-youtube>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </x-slot>
                </x-shop::accordion>
                @endif
            @endif
        @endforeach
        
        <!-- Reviews Accordion
        <x-shop::accordion
            class="max-md:border-none"
            :is-active="false"
        >
            <x-slot:header
                class="max-md:!py-3 max-sm:!py-2"
                id="backgroundTableHeaderFooter"
            >
                <p class="text-base font-medium"> -->
                    {{-- @lang('shop::app.products.view.review') --}}
                <!-- </p>
            </x-slot>

            <x-slot:content> -->
            {{-- @include('shop::products.view.reviews') --}}
            <!-- </x-slot>
        </x-shop::accordion> -->
    </div>

    <!-- Featured Products -->
    <x-shop::products.carousel
        :title="trans('shop::app.products.view.related-product-title')"
        :src="route('shop.api.products.related.index', ['id' => $product->id])"
    />

    <!-- Upsell Products -->
    <x-shop::products.carousel
        :title="trans('shop::app.products.view.up-sell-title')"
        :src="route('shop.api.products.up-sell.index', ['id' => $product->id])"
    />

    {!! view_render_event('bagisto.shop.products.view.after', ['product' => $product]) !!}

    @pushOnce('scripts')
        <script type="module" src="https://cdn.jsdelivr.net/npm/@justinribeiro/lite-youtube@1/lite-youtube.min.js"></script>
        <script
            type="text/x-template"
            id="v-product-template"
        >
            <x-shop::form
                v-slot="{ meta, errors, handleSubmit }"
                as="div"
            >
                <form
                    ref="formData"
                    @submit="handleSubmit($event, addToCart)"
                >
                    <input
                        type="hidden"
                        name="product_id"
                        value="{{ $product->id }}"
                    >

                    <input
                        type="hidden"
                        name="is_buy_now"
                        v-model="is_buy_now"
                    >

                    <div class="container px-[60px] max-1180:px-0">
                        <div class="mt-12 flex gap-9 max-1180:flex-wrap max-lg:mt-0 max-sm:gap-y-4">
                            <!-- Gallery Blade Inclusion -->
                            @include('shop::products.view.gallery')

                            <!-- Details -->
                            <div class="relative flex-1 max-1180:w-full max-1180:px-5 max-sm:px-4">
                                {!! view_render_event('bagisto.shop.products.name.before', ['product' => $product]) !!}

                                <div class="flex justify-between gap-4">
                                    <h1 class="text-3xl font-medium max-sm:text-xl">
                                        {{ $product->name }}
                                    </h1>

                                    @if (core()->getConfigData('customer.settings.wishlist.wishlist_option'))
                                        <div
                                            id="backgroundProductWishlistButton"
                                            class="flex max-h-[46px] min-h-[46px] min-w-[46px] cursor-pointer items-center justify-center rounded-full border text-2xl transition-all hover:opacity-[0.8] max-sm:max-h-7 max-sm:min-h-7 max-sm:min-w-7 max-sm:text-base"
                                            role="button"
                                            aria-label="@lang('shop::app.products.view.add-to-wishlist')"
                                            tabindex="0"
                                            :class="isWishlist ? 'icon-heart-fill text-red-600 border-[#FFD940]' : 'icon-heart'"
                                            @click="addToWishlist"
                                        >
                                        </div>
                                    @endif
                                </div>

                                {!! view_render_event('bagisto.shop.products.name.after', ['product' => $product]) !!}

                                <!-- Rating -->
                                {!! view_render_event('bagisto.shop.products.rating.before', ['product' => $product]) !!}

                                @if ($totalRatings = $reviewHelper->getTotalRating($product))
                                    <!-- Scroll To Reviews Section and Activate Reviews Tab -->
                                    <div
                                        class="mt-1 w-max cursor-pointer max-sm:mt-1.5"
                                        role="button"
                                        tabindex="0"
                                        @click="scrollToReview"
                                    >
                                        <x-shop::products.ratings
                                            class="transition-all hover:border-gray-400 max-sm:px-3 max-sm:py-1"
                                            :average="$avgRatings"
                                            :total="$totalRatings"
                                            ::rating="true"
                                        />
                                    </div>
                                @endif

                                {!! view_render_event('bagisto.shop.products.rating.after', ['product' => $product]) !!}

                                <!-- Pricing -->
                                {!! view_render_event('bagisto.shop.products.price.before', ['product' => $product]) !!}

                                @if ($product->type !== 'bundle' && $product->getTypeInstance()->isSaleable())
                                    <p class="mt-[22px] flex items-center gap-2.5 text-2xl !font-medium max-sm:mt-2 max-sm:gap-x-2.5 max-sm:gap-y-0 max-sm:text-lg">
                                        {!! $product->getTypeInstance()->getPriceHtml() !!}
                                    </p>
                                @endif

                                <!-- @if (\Webkul\Tax\Facades\Tax::isInclusiveTaxProductPrices())
                                    <span class="text-sm font-normal text-zinc-500 max-sm:text-xs">
                                        (@lang('shop::app.products.view.tax-inclusive'))
                                    </span>
                                @endif -->

                                @if (count($product->getTypeInstance()->getCustomerGroupPricingOffers()))
                                    <div class="mt-2.5 grid gap-1.5">
                                        @foreach ($product->getTypeInstance()->getCustomerGroupPricingOffers() as $offer)
                                            <p class="text-zinc-500 [&>*]:text-black">
                                                {!! $offer !!}
                                            </p>
                                        @endforeach
                                    </div>
                                @endif

                                {!! view_render_event('bagisto.shop.products.price.after', ['product' => $product]) !!}

                                {!! view_render_event('bagisto.shop.products.short_description.before', ['product' => $product]) !!}

                                <p class="mt-6 text-lg text-justify text-zinc-500 max-sm:mt-1.5 max-sm:text-sm">
                                    {!! $product->short_description !!}
                                </p>

                                <p class="mt-6 text-md text-justify text-zinc-500 max-sm:mt-1.5 max-sm:text-sm">
                                    Référence : {!! $product->sku !!}
                                </p>

                                <p class="mt-2 text-md text-justify text-zinc-500 max-sm:mt-1.5 max-sm:text-sm">
                                    @foreach($product->artistes as $artiste)
                                        @if(!is_null($artiste))
                                            @if($loop->first)
                                                Artiste :
                                                <a class="!text-[#FFD940]" href="/artistes/{{ $artiste->slug}}-{{ $artiste->id}}">
                                                    {!! $artiste->name !!}
                                                </a>
                                            @else
                                            | <a class="!text-[#FFD940]" href="/artistes/{{ $artiste->slug}}-{{ $artiste->id}}">
                                                    {!! $artiste->name !!}
                                                </a>
                                            @endif
                                        @endif
                                    @endforeach
                                </p>

                                @if ($product->style)
                                    <p class="mt-2 text-md text-zinc-500 max-sm:mt-1.5 max-sm:text-sm">
                                        Style : {!! $product->style !!}
                                    </p>
                                @endif

                                @if ($product->release_date)
                                <p class="mt-2 text-md text-zinc-500 max-sm:mt-1.5 max-sm:text-sm">
                                    Date de sortie : {!! date("d.m.Y", strtotime($product->release_date)) !!}
                                </p>
                                    @if ($isPreorder)
                                        <p class="mt-6 text-justify text-md p-3 !border-black rounded-lg !text-white bg-[#343A40]">
                                            Il s'agit d'un produit en précommande. Dès qu'il sera disponible en stock, votre commande sera expédiée.
                                            <!--{!! (strtotime($product->release_date) - strtotime(date("Y-m-d")))/86400 !!} jours restants avant la sortie.-->
                                        </p>
                                    @endif
                                @endif

                                {!! view_render_event('bagisto.shop.products.short_description.after', ['product' => $product]) !!}

                                @include('shop::products.view.types.configurable')

                                @include('shop::products.view.types.grouped')

                                @include('shop::products.view.types.bundle')

                                @include('shop::products.view.types.downloadable')


                                <!-- Product Actions and Qunatity Box -->
                                <div class="mt-8 flex max-w-[470px] gap-4 max-sm:mt-4">

                                    {!! view_render_event('bagisto.shop.products.view.quantity.before', ['product' => $product]) !!}

                                    @if ($product->getTypeInstance()->showQuantityBox() && $product->type !== 'bundle')
                                        <x-shop::quantity-changer
                                            name="quantity"
                                            value="1"
                                            class="{{ 'gap-x-4 rounded-xl px-7 py-4 max-md:py-3 max-sm:gap-x-5 max-sm:rounded-lg max-sm:px-4 max-sm:py-1.5' . (!$product->getTypeInstance()->isSaleable() ? ' opacity-50 pointer-events-none cursor-not-allowed' : '') }}"
                                        />
                                    @endif

                                    {!! view_render_event('bagisto.shop.products.view.quantity.after', ['product' => $product]) !!}

                                    @if (core()->getConfigData('sales.checkout.shopping_cart.cart_page'))
                                        @if ($isPreorder)
                                            <!-- Add To Cart Button -->
                                            {!! view_render_event('bagisto.shop.products.view.add_to_cart.before', ['product' => $product]) !!}
                                            <x-shop::button
                                                type="submit"
                                                class="primary-button w-full max-w-full max-md:py-3 max-sm:rounded-lg max-sm:py-1.5"
                                                button-type="secondary-button"
                                                :loading="false"
                                                :title="$product->isSaleable(1) ? 'Précommander' : 'En rupture de stock'"
                                                :disabled="! $product->isSaleable(1)"
                                                ::loading="isStoring.addToCart"
                                            />
                                            {!! view_render_event('bagisto.shop.products.view.add_to_cart.after', ['product' => $product]) !!}
                                        @else
                                            <!-- Add To Cart Button -->
                                            {!! view_render_event('bagisto.shop.products.view.add_to_cart.before', ['product' => $product]) !!}
                                            <x-shop::button
                                                type="submit"
                                                class="primary-button w-full max-w-full max-md:py-3 max-sm:rounded-lg max-sm:py-1.5"
                                                button-type="secondary-button"
                                                :loading="false"
                                                :title="$product->isSaleable(1) ? trans('shop::app.products.view.add-to-cart') : 'En rupture de stock'"
                                                :disabled="! $product->isSaleable(1)"
                                                ::loading="isStoring.addToCart"
                                            />
                                            {!! view_render_event('bagisto.shop.products.view.add_to_cart.after', ['product' => $product]) !!}

                                        @endif
                                    @endif
                                </div>

                                <!-- Buy Now Button -->
                                @if (core()->getConfigData('sales.checkout.shopping_cart.cart_page'))
                                    {!! view_render_event('bagisto.shop.products.view.buy_now.before', ['product' => $product]) !!}

                                    @if (core()->getConfigData('catalog.products.storefront.buy_now_button_display'))
                                        <x-shop::button
                                            type="submit"
                                            class="primary-button mt-5 w-full max-w-[470px] max-md:py-3 max-sm:mt-3 max-sm:rounded-lg max-sm:py-1.5"
                                            button-type="secondary-button"
                                            :title="trans('shop::app.products.view.buy-now')"
                                            :disabled="! $product->isSaleable(1)"
                                            ::loading="isStoring.buyNow"
                                            @click="is_buy_now=1;"
                                        />
                                    @endif

                                    {!! view_render_event('bagisto.shop.products.view.buy_now.after', ['product' => $product]) !!}
                                @endif

                                {!! view_render_event('bagisto.shop.products.view.additional_actions.before', ['product' => $product]) !!}

                                <!-- Share Buttons -->
                                <div class="flex gap-9 max-md:mt-4 max-md:flex-wrap max-sm:justify-center max-sm:gap-3">
                                    {!! view_render_event('bagisto.shop.products.view.compare.before', ['product' => $product]) !!}

                                    <div
                                        class="flex cursor-pointer items-center justify-center gap-2.5 max-sm:gap-1.5 max-sm:text-base"
                                        role="button"
                                        tabindex="0"
                                        @click="is_buy_now=0; addToCompare({{ $product->id }})"
                                    >
                                        @if (core()->getConfigData('catalog.products.settings.compare_option'))
                                            <span
                                                class="icon-compare text-2xl"
                                                role="presentation"
                                            ></span>

                                            @lang('shop::app.products.view.compare')
                                        @endif
                                    </div>

                                    {!! view_render_event('bagisto.shop.products.view.compare.after', ['product' => $product]) !!}
                                </div>

                                {!! view_render_event('bagisto.shop.products.view.additional_actions.after', ['product' => $product]) !!}
                            </div>
                        </div>
                    </div>
                </form>
            </x-shop::form>
        </script>

        <script type="module">
            app.component('v-product', {
                template: '#v-product-template',

                data() {
                    return {
                        isWishlist: Boolean("{{ (boolean) auth()->guard()->user()?->wishlist_items->where('channel_id', core()->getCurrentChannel()->id)->where('product_id', $product->id)->count() }}"),

                        isCustomer: '{{ auth()->guard('customer')->check() }}',

                        is_buy_now: 0,

                        isStoring: {
                            addToCart: false,

                            buyNow: false,
                        },
                    }
                },

                methods: {
                    addToCart(params) {
                        const operation = this.is_buy_now ? 'buyNow' : 'addToCart';

                        this.isStoring[operation] = true;

                        let formData = new FormData(this.$refs.formData);

                        this.ensureQuantity(formData);

                        this.$axios.post('{{ route("shop.api.checkout.cart.store") }}', formData, {
                                headers: {
                                    'Content-Type': 'multipart/form-data'
                                }
                            })
                            .then(response => {
                                if (response.data.message) {
                                    this.$emitter.emit('update-mini-cart', response.data.data);

                                    this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                                    if (response.data.redirect) {
                                        window.location.href= response.data.redirect;
                                    }
                                } else {
                                    this.$emitter.emit('add-flash', { type: 'warning', message: response.data.data.message });
                                }

                                this.isStoring[operation] = false;
                            })
                            .catch(error => {
                                this.isStoring[operation] = false;

                                this.$emitter.emit('add-flash', { type: 'warning', message: error.response.data.message });
                            });
                    },

                    addToWishlist() {
                        if (this.isCustomer) {
                            this.$axios.post('{{ route('shop.api.customers.account.wishlist.store') }}', {
                                    product_id: "{{ $product->id }}"
                                })
                                .then(response => {
                                    this.isWishlist = ! this.isWishlist;

                                    this.$emitter.emit('add-flash', { type: 'success', message: response.data.data.message });
                                })
                                .catch(error => {});
                        } else {
                            window.location.href = "{{ route('shop.customer.session.index')}}";
                        }
                    },

                    addToCompare(productId) {
                        /**
                         * This will handle for customers.
                         */
                        if (this.isCustomer) {
                            this.$axios.post('{{ route("shop.api.compare.store") }}', {
                                    'product_id': productId
                                })
                                .then(response => {
                                    this.$emitter.emit('add-flash', { type: 'success', message: response.data.data.message });
                                })
                                .catch(error => {
                                    if ([400, 422].includes(error.response.status)) {
                                        this.$emitter.emit('add-flash', { type: 'warning', message: error.response.data.data.message });

                                        return;
                                    }

                                    this.$emitter.emit('add-flash', { type: 'error', message: error.response.data.message});
                                });

                            return;
                        }

                        /**
                         * This will handle for guests.
                         */
                        let existingItems = this.getStorageValue(this.getCompareItemsStorageKey()) ?? [];

                        if (existingItems.length) {
                            if (! existingItems.includes(productId)) {
                                existingItems.push(productId);

                                this.setStorageValue(this.getCompareItemsStorageKey(), existingItems);

                                this.$emitter.emit('add-flash', { type: 'success', message: "@lang('shop::app.products.view.add-to-compare')" });
                            } else {
                                this.$emitter.emit('add-flash', { type: 'warning', message: "@lang('shop::app.products.view.already-in-compare')" });
                            }
                        } else {
                            this.setStorageValue(this.getCompareItemsStorageKey(), [productId]);

                            this.$emitter.emit('add-flash', { type: 'success', message: "@lang('shop::app.products.view.add-to-compare')" });
                        }
                    },

                    getCompareItemsStorageKey() {
                        return 'compare_items';
                    },

                    setStorageValue(key, value) {
                        localStorage.setItem(key, JSON.stringify(value));
                    },

                    getStorageValue(key) {
                        let value = localStorage.getItem(key);

                        if (value) {
                            value = JSON.parse(value);
                        }

                        return value;
                    },

                    scrollToReview() {
                        let accordianElement = document.querySelector('#review-accordian-button');

                        if (accordianElement) {
                            accordianElement.click();

                            accordianElement.scrollIntoView({
                                behavior: 'smooth'
                            });
                        }
                        
                        let tabElement = document.querySelector('#review-tab-button');

                        if (tabElement) {
                            tabElement.click();

                            tabElement.scrollIntoView({
                                behavior: 'smooth'
                            });
                        }
                    },

                    ensureQuantity(formData) {
                        if (! formData.has('quantity')) {
                            formData.append('quantity', 1);
                        }
                    },
                },
            });
        </script>
    @endPushOnce
</x-shop::layouts>
