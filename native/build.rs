use std::env;

fn main() {
    println!("cargo:rerun-if-env-changed=QRCODE_VERSION");
    println!(
        "cargo:rustc-env=QRCODE_VERSION={}",
        env::var("QRCODE_VERSION").unwrap_or_else(|_| development())
    );
}

fn development() -> String {
    let hash = include_bytes!("qrcode.h")
        .iter()
        .fold(0xcbf2_9ce4_8422_2325_u64, |hash, &byte| {
            (hash ^ u64::from(byte)).wrapping_mul(0x0100_0000_01b3)
        });

    format!("dev-{hash:016x}")
}
