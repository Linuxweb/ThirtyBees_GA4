<?php
/* analytics4.php
 *
 * Copyright (c) 2026 LinuxISP (Pty) Ltd
 * You (being anyone who is not LinuxISP (Pty) Ltd may download and use this plugin / code in your own website in conjunction with a registered and active Google account. If your Google account is terminated for any reason, you may not use this plugin / code or part thereof.
 * Except as expressly indicated in this licence, you may not use, copy, modify or distribute this plugin / code or part thereof in any way.
 * Grant: “Licensor hereby grants Licensee a non-exclusive, non-transferable, revocable right to use, run, and modify the Object Code and Source Code solely for Licensee’s internal purposes. Licensee may not distribute, transmit, publish, sublicense, rent, lease, sell, or otherwise transfer the Object Code or Source Code or Derivative Works to any third party.”
 * 
 * 
 * @author     Ruben Venter (ruben@linuxweb.co.za)
 * @version    1.0
 * @date       13/07/2026
 *
 * @link       https://github.com/Linuxweb/ThirtyBees_GA4/
 */

if (!defined('_TB_VERSION_')) {
    exit;
}

class Analytics4 extends Module
{
    public function __construct()
    {
        $this->name = 'analytics4';
        $this->tab = 'analytics_stats';
        $this->version = '1.0';
        $this->author = 'Linuxweb';
        $this->need_instance = 0;

        parent::__construct();

        $this->displayName = $this->l('Google Analytics 4');
        $this->description = $this->l('This module connects your ThirtyBees e-commerce store to Google Analytics 4 (GA4) so Google can track what happens on your website.');
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('displayHeader')
            && $this->registerHook('displayOrderConfirmation')
            && Configuration::updateValue('ANALYTICS4_MEASUREMENT_ID', '')
            && Configuration::updateValue('ANALYTICS4_DEBUG_MODE', 0);
    }

    public function uninstall()
    {
        return parent::uninstall()
            && Configuration::deleteByName('ANALYTICS4_MEASUREMENT_ID')
            && Configuration::deleteByName('ANALYTICS4_DEBUG_MODE');
    }

    public function getContent()
    {
        $output = '';
        if (Tools::isSubmit('submitAnalytics4')) {
            $measurementId = trim((string)Tools::getValue('ANALYTICS4_MEASUREMENT_ID'));
            $debugMode = (int)Tools::getValue('ANALYTICS4_DEBUG_MODE');

            if ($measurementId !== '' && !preg_match('/^G-[A-Z0-9]+$/', $measurementId)) {
                $output .= $this->displayError($this->l('Invalid Measurement ID. It should look like G-XXXXXXXXX.'));
            } else {
                Configuration::updateValue('ANALYTICS4_MEASUREMENT_ID', $measurementId);
                Configuration::updateValue('ANALYTICS4_DEBUG_MODE', $debugMode);
                $output .= $this->displayConfirmation($this->l('Settings saved'));
                if ($debugMode) {
                    $output .= $this->displayWarning($this->l('Debug mode is ON: every visitor is now flagged as debug/test traffic and may be excluded from your standard GA4 reports. Turn this off once you are done testing in DebugView.'));
                }
            }
        }

        $this->context->smarty->assign([
            'measurement_id' => Configuration::get('ANALYTICS4_MEASUREMENT_ID'),
            'debug_mode'     => (bool)Configuration::get('ANALYTICS4_DEBUG_MODE'),
        ]);

        return $output . $this->display(__FILE__, 'views/templates/admin/config.tpl');
    }

    
    //Hook to load the remote Gtag library in the <head>
    
    public function hookDisplayHeader($params)
    {
        $id = Configuration::get('ANALYTICS4_MEASUREMENT_ID');
        if (!$id) return '';

        // The save handler validates new values, but this deliberately does
        // NOT re-reject an already-stored id at render time - doing so would
        // silently kill tracking for any value saved before that validation
        // existed, or anything slightly outside the expected pattern, with no
        // error shown anywhere. Escaping (below) is what actually needs to be
        // unconditional, since $id is concatenated into an HTML attribute.

        /*
        debug_mode must stay off in production: GA4 excludes/quarantines
        debug-flagged hits from standard reports (and the Developer Traffic
        filter, if enabled on the property, drops them entirely). Only turn
        it on via the module settings while actively using DebugView, then
        turn it back off. 
        */

        $configParams = ['cookie_domain' => 'none'];

        if (Configuration::get('ANALYTICS4_DEBUG_MODE')) {
            $configParams['debug_mode'] = true;
        }

        $configArgs = json_encode($id) . ', ' . json_encode($configParams);

        return '
        <script src="https://www.googletagmanager.com/gtag/js?id=' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') . '"></script>
        <script>
          window.dataLayer = window.dataLayer || [];
          function gtag(){dataLayer.push(arguments);}
          gtag("js", new Date());
          gtag("config", ' . $configArgs . ');
        </script>';
    }

    
    //Hook to track the Purchase event
    
    public function hookDisplayOrderConfirmation($params)
    {
        $id = Configuration::get('ANALYTICS4_MEASUREMENT_ID');
        if (!$id) {
            return '';
        }

        // 1. Robust Order Detection
        $order = null;
        if (isset($params['objOrder'])) {
            $order = $params['objOrder'];
        } elseif (isset($params['order'])) {
            $order = $params['order'];
        } elseif (Tools::getValue('id_order')) {
            $order = new Order((int)Tools::getValue('id_order'));
        }

        if (!Validate::isLoadedObject($order)) {
            return '';
        }

        // 2. Prepare Data
        $currency = new Currency((int)$order->id_currency);
        $products = $order->getProducts();
        $items = [];

        foreach ($products as $p) {
            $items[] = [
                'item_id'   => $p['product_id'],
                'item_name' => $p['product_name'],
                'price'     => (float)$p['unit_price_tax_incl'],
                'quantity'  => (int)$p['product_quantity'],
            ];
        }

        $itemsJson    = json_encode($items);
        $orderId      = pSQL($order->reference);
        $value        = (float)$order->total_paid_tax_incl;
        $currencyCode = pSQL($currency->iso_code);

        // 3. Emit purchase event inline - no template dependency
        return '
        <script>
          gtag("event", "purchase", {
            transaction_id: "' . $orderId . '",
            value:          ' . $value . ',
            currency:       "' . $currencyCode . '",
            items:          ' . $itemsJson . '
          });
        </script>';
    }
}
