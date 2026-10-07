fn main() {
    println!("cargo:rerun-if-env-changed=QRCODE_VERSION");
    println!(
        "cargo:rustc-env=QRCODE_VERSION={}",
        std::env::var("QRCODE_VERSION").unwrap_or_else(|_| "dev".to_owned())
    );
}
