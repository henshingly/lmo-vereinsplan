<!DOCTYPE html>
<html lang="de"><head>
<meta charset="utf-8"<!--xmlTag-->>
<meta name="viewport" content="width=device-width, initial-scale=1"<!--xmlTag-->>

<title><!--FensterTitel--></title>
<!--TPL-Info-->
<style type="text/css" media="screen">
        @import "<!--urlCss-->/<!--BasisCssName-->.css";
</style>

<!-- BEGIN BasicsSlider -->
<style type="text/css" media="screen">
        @import "<!--urlCss1-->/<!--BasisCssNameSlider-->_slides.css";
</style>
<!-- BEGIN MooTools --><script type="text/javascript" src="<!--urlVereinsJs-->/vereinsplan-slide.js"></script><!-- END MooTools -->
<script type="text/javascript" <!--EventJs-->>
  <!--EventZeile-->
</script>
<!-- END BasicsSlider -->

</head>
<body class="vp">

<div class="vp-wrap">

  <header class="vp-kopf">
    <h1 class="vp-art"><!--PlanArt--></h1>
    <p class="vp-verein"><!--VereinsNameLang--></p>
  </header>

  <nav class="vp-menu">
    <span class="vp-menutext"><!--topmenutext1--></span>
    <a class="menu vp-chip" <!--urlAuswahl1-->><!--txtAuswahl1--></a>
    <a class="menu vp-chip" <!--urlAuswahl2-->><!--txtAuswahl2--></a>
  </nav>

  <!-- BEGIN SliderMenu -->
  <nav class="vp-menu vp-slidermenu">
    <span class="vp-menutext"><!--slidermenutxt1--></span>
    <button type="button" class="vp-chip" onclick="OpenClose('show')" title="<!--imgTitel1-->"><img class="slideimg" src="<!--urlImg-->/open.svg" alt=""<!--xmlTag-->><span><!--imgText1--></span></button>
    <button type="button" class="vp-chip" onclick="OpenClose('hide')" title="<!--imgTitel2-->"><img class="slideimg" src="<!--urlImg-->/close.svg" alt=""<!--xmlTag-->><span><!--imgText2--></span></button>
  </nav>
  <!-- END SliderMenu -->

  <main class="vp-inhalt">
            <!-- BEGIN Inhalt -->
            <!--Monatszeile-->

              <!-- BEGIN SliderDev -->
              <!--MonatsInfoSlider-->
              <div class="tvhplan_title_left">
                <div class="tvhplan_title">
                  <A class="tvhplan_title_text" id="toggleplan_<!--MonatNameKlein-->" name="toggleplan_<!--MonatNameKlein-->"><!--MonatName--></A>
                </div>
              </div>
              <div class="slideText" id="plan_<!--MonatNameKlein-->">
              <!-- END SliderDev -->

              <!-- BEGIN KopfMonat -->
                <!--InfoKopfMonat-->
                <table class="Tab_Inhalt2 vp-monat">
                  <tr class="vp-kopfzeile">
                    <td class="Kopf2_U_Nr vp-nr"><!--KSpielNr--></td>
                    <td class="Kopf2_U_Nr vp-st"><!--KSpieltag--></td>
                    <td class="Kopf2_U_Wt vp-tag"><!--KWoTag--></td>
                    <td class="Kopf2_U_Da vp-datum"><!--KDatum--></td>
                    <td class="Kopf2_U_Ze vp-zeit"><!--KUhrzeit--></td>
                    <td class="Kopf2_U_Url vp-heimurl"><!--KHeimUrl--></td>
                    <td class="Kopf2_U_TF vp-heim"><!--KHeim--></td>
                    <td class="Kopf2_U_Img vp-heimlogo"><!--KHeimLogo--></td>
                    <td class="Kopf2_U_Nr vp-heimtore"><!--KHeimTore--></td>
                    <td class="Kopf2_U_Tr vp-trenn"><!--KTrenn--></td>
                    <td class="Kopf2_U_Nr vp-gasttore"><!--KGastTore--></td>
                    <td class="Kopf2_U_Img vp-gastlogo"><!--KGastLogo--></td>
                    <td class="Kopf2_U_TF vp-gast"><!--KGast--></td>
                    <td class="Kopf2_U_Url vp-gasturl"><!--KGastUrl--></td>
                    <td class="Kopf2_U_To vp-ergebnis"><!--KTore--></td>
                    <td class="Kopf2_U_LN vp-liga"><!--KLiganame--></td>
                    <td class="Kopf2_U_Da vp-ligadatum"><!--KLigaDatum--></td>
                    <td class="Kopf2_U_No vp-notiz"><!--KNotiz--></td>
                    <td class="Kopf2_U_B vp-bericht"><!--KBericht--></td>
                  </tr>
                <!-- END KopfMonat -->

                <!-- BEGIN MonatszeileStat -->
                  <!--MonatsInfoStat-->
                  <tr class="vp-monatzeile"><td class="sptzeile" colspan="19"><a name="monat<!--MonatNrStat-->"><!--MonatNameStat--></a></td></tr>
                <!-- END MonatszeileStat -->

                  <!--KWzeile-->
                  <!-- BEGIN WochenNr -->
                  <tr class="vp-kwzeile"><td  class="kwzeile" colspan="19"><a name="kw<!--KWNr-->">&nbsp;</a></td></tr>
                  <!-- END WochenNr -->

                  <!-- BEGIN BackColor1 -->
                  <tr class="BackColor1 vp-spiel"><!--Setme1-->
                  <!-- END BackColor1 -->
                  <!-- BEGIN BackColor2 -->
                  <tr class="BackColor2 vp-spiel"><!--Setme2-->
                  <!-- END BackColor2 -->
                    <td class="xinhalt_Nr vp-nr"><!--SpielNr--></td>
                    <td class="xinhalt_Nr vp-st"><!--Spieltag--></td>
                    <td class="xinhalt_Wt vp-tag"><!--WoTag--></td>
                    <td class="xinhalt_Da vp-datum"><!--Datum--></td>
                    <td class="xinhalt_Ze vp-zeit"><!--Uhrzeit--></td>
                    <td class="xinhalt_Url vp-heimurl"><!--HeimUrl--></td>
                    <td class="xinhalt_TF vp-heim"><!--Heim--></td>
                    <td class="xinhalt_Img vp-heimlogo"><!--HeimLogoUrl--></td>
                    <td class="xinhalt_Nr vp-heimtore"><!--HeimTore--></td>
                    <td class="xinhalt_Tr vp-trenn"><!--Trenn--></td>
                    <td class="xinhalt_Nr vp-gasttore"><!--GastTore--></td>
                    <td class="xinhalt_Img vp-gastlogo"><!--GastLogoUrl--></td>
                    <td class="xinhalt_TF vp-gast"><!--Gast--></td>
                    <td class="xinhalt_Url vp-gasturl"><!--GastUrl--></td>
                    <td class="xinhalt_To vp-ergebnis"><!--Tore--></td>
                    <td class="xinhalt_LN vp-liga"><!--Liganame--></td>
                    <td class="xinhalt_Da vp-ligadatum"><!--LigaDatum--></td>
                    <td class="xinhalt_No vp-notiz"><!--Notiz--></td>
                    <td class="xinhalt_B vp-bericht"><!--Bericht--></td>
                  </tr>
            <!-- END Inhalt -->

              <!-- BEGIN SliderDevEnd -->
                </table>
              </div><!--SliderDevEndDummy-->
              <!-- END SliderDevEnd -->

                <!-- BEGIN StaticEnd -->
                </table><!--StaticEndDummy-->
                <!-- END StaticEnd -->
  </main>

  <footer class="vp-fuss">
    <span class="infoL"><!--VERSION-->&nbsp;<!--ZEITSTEMPEL--></span>
    <!-- BEGIN CREATEPDF -->
    <a class="menu vp-chip infoR" <!--targetPDF--> <!--urlPDF-->><!--txtPDF--></a>
    <!-- END CREATEPDF -->
  </footer>

  <!-- END Liga -->

</div>
</body></html>
