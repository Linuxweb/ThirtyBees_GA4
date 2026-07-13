{* config.tpl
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
 *}

<form method="post">
  <div class="panel">
    <h3>Google Analytics 4 Settings</h3>
    <label>Measurement ID (G-XXXXXXX)</label>
    <input type="text"
      name="ANALYTICS4_MEASUREMENT_ID"
      value="{$measurement_id|escape:'html'}"
      class="form-control">
    <br>
    <label>
      <input type="checkbox"
        name="ANALYTICS4_DEBUG_MODE"
        value="1"
        {if $debug_mode}checked{/if}>
      Enable debug mode (DebugView testing only)
    </label>
    <p class="help-block">
      Only enable this while actively watching GA4 DebugView. While on, every
      visitor is flagged as debug/test traffic, which GA4 may exclude from
      your standard reports. Turn it back off when you're done testing.
    </p>
    <br>
    <button type="submit" name="submitAnalytics4" class="btn btn-primary">
      Save
    </button>
  </div>
</form>
