{{-- One browser copy of Calculators::productPrice (server), used by the single calculator and the products sheet. --}}
<script nonce="{{ $cspNonce }}">
window.atharProductPrice=function(raw){
  var fmt=function(n,d){return Number(n).toLocaleString('en-US',{maximumFractionDigits:d,minimumFractionDigits:d})},pos=function(k){var v=parseFloat(raw(k));return isNaN(v)?0:Math.max(0,v)};
  var c=pos('cost')+pos('packaging')+pos('shipping')+pos('marketing')+pos('returns')+pos('other'),f=pos('fees')/100,m=pos('margin')/100,p=pos('price');
  var up=function(n){return Math.ceil(Number((n*100).toFixed(6)))/100},r2=function(n){return (n<0?-1:1)*Math.round(Number((Math.abs(n)*100).toFixed(6)))/100};
  var be=c>0&&f<1?up(c/(1-f)):null,t=c>0&&f+m<1?up(c/(1-f-m)):null,g=c>0&&p>0?r2(p*(1-f)-c):null;
  var msg=c<=0?'أدخل تكلفة المنتج أولاً.':t===null?'مجموع الرسوم والهامش يبلغ 100٪ أو أكثر، ولا يوجد سعر يحقق ذلك. خفّض أحدهما.':g===null?'هذا السعر يغطي التكلفة والرسوم ويترك لك الهامش الذي طلبته.':g<0?'تخسر '+fmt(-g,2)+' في كل طلب بسعرك الحالي.':p>=t?'سعرك الحالي يحقق هدفك، ويترك لك '+fmt(g,2)+' من كل طلب.':'سعرك الحالي يترك لك '+fmt(g,2)+' من كل طلب، وهو أقل من هدفك.';
  return {h:t===null?'—':fmt(t,2),rows:[['تكاليف الطلب قبل رسوم الدفع',fmt(c,2)],['أقل سعر يغطي هذه التكاليف',be===null?'—':fmt(be,2)],['المتبقي من الطلب بسعرك الحالي',g===null?'— (أدخل سعرك)':fmt(g,2)],['هامشك الحالي',g===null?'—':fmt(g/p*100,1)+'٪']],m:msg};
};
</script>
