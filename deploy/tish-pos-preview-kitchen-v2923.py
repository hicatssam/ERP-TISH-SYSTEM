#!/usr/bin/env python3
"""TISH V29.2.3: fix scalar kitchen status collection in POS order preview."""
import argparse, shutil, subprocess
from pathlib import Path
from datetime import datetime

FILE=Path('resources/views/sales/orders/partials/pos-preview.blade.php')
MARK='TISH-POS-PREVIEW-KITCHEN-STATUS-V2923'
BEFORE='$topvTickets = $order->kitchenTickets->map(fn ($t) => $t->statusValue());'
AFTER='// '+MARK+'\n    $topvTickets = $order->kitchenTickets->toBase()->map(fn ($t) => $t->statusValue());'

def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args()
    root=Path(args.root).resolve();p=root/FILE
    old=p.read_text(encoding='utf-8')
    if MARK in old:
        print('ALREADY INSTALLED');return
    if old.count(BEFORE)!=1 or "$topvTickets->intersect(['queued','preparing'])" not in old:
        raise SystemExit('STOP: expected kitchen status collection anchors not found')
    new=old.replace(BEFORE,AFTER,1)
    artisan=['sudo','-u','user','/usr/bin/php8.5','-d','date.timezone=UTC','artisan']
    # Regression test with Laravel collections, no database reads/writes.
    php=r'''require "vendor/autoload.php";
$empty = new \Illuminate\Database\Eloquent\Collection();
if ($empty->toBase()->map(fn ($t) => $t->statusValue())->intersect(["queued","preparing"])->isNotEmpty()) exit(1);
foreach (["queued","preparing","ready","served"] as $state) {
    $tickets = new \Illuminate\Database\Eloquent\Collection([new class($state) {
        public function __construct(private string $s) {}
        public function statusValue() { return $this->s; }
    }]);
    $states = $tickets->toBase()->map(fn ($t) => $t->statusValue());
    if ($states->intersect(["queued","preparing"])->isNotEmpty() !== in_array($state,["queued","preparing"],true)) exit(2);
    if ($states->contains("ready") !== ($state === "ready")) exit(3);
}
echo "PASS: empty and nonempty kitchen state collections\n";'''
    subprocess.run(['sudo','-u','user','/usr/bin/php8.5','-d','date.timezone=UTC','-r',php],cwd=root,check=True)
    print('PASS: installed preview anchors')
    if args.check:print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/pos-preview-kitchen-v2923-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    dest=backup/FILE;dest.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dest)
    try:
        p.write_text(new,encoding='utf-8')
        subprocess.run(artisan+['view:cache'],cwd=root,check=True)
    except BaseException:
        shutil.copy2(dest,p)
        subprocess.run(artisan+['view:clear'],cwd=root,check=False)
        subprocess.run(artisan+['view:cache'],cwd=root,check=False)
        raise
    print('SUCCESS: TISH POS PREVIEW KITCHEN STATUS V29.2.3')
    print('SUCCESS: Empty kitchen tickets no longer call Eloquent model intersection')
    print('DATABASE, ORDER STATUS, PAYMENTS AND QR ALERTS UNCHANGED')
    print('BACKUP:',backup)

if __name__=='__main__':main()
