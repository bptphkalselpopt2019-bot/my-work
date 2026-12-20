import fs from 'fs';
function add(p, fn) {
  let s = fs.readFileSync(p, 'utf8');
  const needle = `function ${fn}() {`;
  if (s.includes(needle) && !s.split(needle)[1].startsWith('\n    const { t } = useI18n();')) {
    s = s.replace(needle, needle + "\n    const { t } = useI18n();");
    fs.writeFileSync(p, s);
    console.log('added', fn);
  } else console.log('skip', fn);
}
add('E:/WEBApp/sim-bpt/resources/js/pages/OptReporting/DpiReporting/Index.tsx', 'DpiPrototype');
add('E:/WEBApp/sim-bpt/resources/js/pages/OptReporting/SeranganOpt/Index.tsx', 'SeranganOptPrototype');
